<?php
namespace Modules\Ur\Models;

use CodeIgniter\Model;

class ReviewFindingModel extends Model
{
    public const CHECKS = 'dt01_bpjs_ur_review_checks';
    public const FINDINGS = 'dt01_bpjs_ur_review_findings';
    public const STATUSES = ['belum_ditinjau'=>'Belum ditinjau','sedang_ditinjau'=>'Sedang ditinjau','selesai'=>'Selesai'];
    private $schemaReady = false;

    public function ready(): bool
    {
        return $this->db->tableExists(self::CHECKS) && $this->db->tableExists(self::FINDINGS);
    }

    public function requireReady(): void
    {
        if ($this->schemaReady) return;
        if (!$this->ready()) throw new \DomainException('Penyimpanan hasil temuan belum tersedia. Administrator perlu menerapkan migrasi Review E-Klaim.');
        $this->schemaReady = true;
    }

    public static function ruleVersion(): string
    {
        $files = [APPPATH.'Modules/Ur/Services/EpisodeReview.php', APPPATH.'Modules/Ur/Models/CaseRuleModel.php'];
        foreach (['auditkoding','topup','ppk1','tumor'] as $name) $files[] = APPPATH.'Modules/Ur/Config/'.$name.'.json';
        return hash('sha256', 'review-v2:'.implode(':', array_map('hash_file', array_fill(0,count($files),'sha256'), $files)));
    }

    public static function key(string $hospital, string $provider, int $year, string $sep): string
    {
        return hash('sha256', json_encode([$hospital,$provider,$year,$sep], JSON_THROW_ON_ERROR));
    }

    public function existing(string $hospital, string $provider, int $year, array $seps): array
    {
        if (!$seps) return [];
        $rows = $this->db->table(self::CHECKS)->select('check_id,input_hash,rule_version,is_current')
            ->where('kode_rs',$hospital)->where('provider',$provider)->where('period_year',$year)->whereIn('sep',$seps)->get()->getResultArray();
        return array_column($rows,null,'check_id');
    }

    public static function inputHash(array $episode, array $history): string
    {
        // Review inputs are separate from financial flagging and display-only fields.
        $episode=array_intersect_key($episode,array_fill_keys(['sep','mrn','admission_date','discharge_date','ptd','diaglist','proclist','inacbg','vent_hour','los','sl','icu_indikator','in_sp','in_sr','in_si','in_sd','c2'],true));
        ksort($episode);
        $history = array_map(static function ($entry) { ksort($entry); return $entry; },$history);
        usort($history,static fn($a,$b)=>strcmp(json_encode($a),json_encode($b)));
        return hash('sha256', json_encode([$episode,$history],JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE));
    }

    public function saveCheck(string $hospital, string $provider, int $year, array $episode, array $findings, string $inputHash, string $version, ?array $sourceHistory = null): void
    {
        $this->requireReady();
        if ($hospital === '' || empty($episode['sep'])) throw new \InvalidArgumentException('Scope pemeriksaan tidak valid.');
        $id = self::key($hospital,$provider,$year,$episode['sep']);
        $record = ['check_id'=>$id,'kode_rs'=>$hospital,'provider'=>$provider,'sep'=>$episode['sep'],'period_year'=>$year,
            'discharge_date'=>$episode['discharge_date'],'service'=>(string)$episode['ptd'], 'input_hash'=>$inputHash,
            'rule_version'=>$version,'checked_at'=>date('Y-m-d H:i:s'),'is_current'=>1,
            'episode_json'=>json_encode(array_diff_key($episode,array_fill_keys(['c2','in_sp','in_sr','in_si','in_sd'],true)),JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE)];
        $this->db->transBegin();
        try {
            if ($sourceHistory !== null) {
                // Locking reads catch source changes that happened after the batch was read.
                $source=$this->db->table('dt01_bpjs_ur_dt')->select(implode(',',array_keys($episode)))
                    ->where('kode_rs',$hospital)->where('sep',$episode['sep'])
                    ->where('discharge_date >=',sprintf('%04d-01-01',$year))->where('discharge_date <',sprintf('%04d-01-01',$year+1))
                    ->where('ptd',$episode['ptd'])->orderBy('discharge_date','DESC')->orderBy('mrn')->limit(1)->getCompiledSelect();
                $suffix=$this->db->DBDriver==='SQLite3' ? '' : ' FOR UPDATE';
                $current=$this->db->query($source.$suffix)->getRowArray();
                $claim=[];
                if ($provider!=='') {
                    $query=$this->db->table('dt01_bpjs_pending_klaim')->select('NOSEP AS sep, STATUS AS status, ALGORITMA AS reason, KETERANGAN_VERIFIKASI AS verification_note, TGLVERIF AS verified_at')
                        ->where('KODEPPK',$provider)->where('NOSEP',$episode['sep'])->orderBy('TGLVERIF','DESC')->getCompiledSelect();
                    $claim=$this->db->query($query.$suffix)->getResultArray();
                }
                if (!$current || self::inputHash($current,$claim)!==$inputHash) throw new \DomainException('Data sumber berubah selama pemeriksaan. Jalankan Automated Flag kembali.');
            }
            // Upsert the check first to serialize competing writes for the same episode.
            $keys = array_keys($record);
            if ($this->db->DBDriver === 'SQLite3') {
                $sql = 'INSERT INTO '.self::CHECKS.' ('.implode(',',$keys).') VALUES ('.implode(',',array_fill(0,count($keys),'?')).') ON CONFLICT(check_id) DO UPDATE SET check_id=excluded.check_id';
            } else {
                $sql = 'INSERT INTO '.self::CHECKS.' ('.implode(',',$keys).') VALUES ('.implode(',',array_fill(0,count($keys),'?')).') ON DUPLICATE KEY UPDATE check_id=VALUES(check_id)';
            }
            if (!$this->db->query($sql,array_values($record))) throw new \RuntimeException('Penyimpanan pemeriksaan gagal.');
            $old = $this->db->table(self::CHECKS)->where('check_id',$id)->get()->getRowArray();
            $same = $old['input_hash'] === $inputHash && $old['rule_version'] === $version;
            $statuses = $same ? array_column($this->db->table(self::FINDINGS)->where('check_id',$id)->get()->getResultArray(),null,'rule_code') : [];
            if (!$this->db->table(self::CHECKS)->where('check_id',$id)->update($record)
                || !$this->db->table(self::FINDINGS)->where('check_id',$id)->delete()) throw new \RuntimeException('Penyimpanan pemeriksaan gagal.');
            $seen = [];
            foreach ($findings as $finding) {
                $code = $finding['rule_code'] ?? $finding['category'].'.'.substr(hash('sha256',$finding['title']),0,32);
                if (isset($seen[$code])) continue;
                $seen[$code] = true;
                $status = $statuses[$code] ?? [];
                if (!$this->db->table(self::FINDINGS)->insert([
                    'finding_id'=>hash('sha256',$id.':'.$code),'check_id'=>$id,'category'=>$finding['category'],'rule_code'=>$code,
                    'title'=>$finding['title'],'note'=>$finding['note'],'entry_status'=>$finding['entry_status'] ?? null,
                    'review_status'=>$status['review_status'] ?? 'belum_ditinjau','reviewed_by'=>$status['reviewed_by'] ?? null,'reviewed_at'=>$status['reviewed_at'] ?? null,
                ])) throw new \RuntimeException('Penyimpanan temuan gagal.');
            }
            if (!$this->db->transStatus() || !$this->db->transCommit()) throw new \RuntimeException('Transaksi pemeriksaan gagal.');
        } catch (\Throwable $e) {
            if (!$this->db->transStatus()) {
                // CI 4.4 keeps a failed transaction flag after a manual rollback.
                // Complete this failed group in non-strict mode so later import rows can proceed.
                $strict=$this->db->transStrict;
                $this->db->transStrict(false);
                try { $this->db->transComplete(); } finally { $this->db->transStrict($strict); }
            } else $this->db->transRollback();
            throw $e;
        }
    }

    private function scope(string $hospital, string $provider, array $filters)
    {
        $this->requireReady();
        $builder=$this->db->table(self::CHECKS.' c')->where('c.kode_rs',$hospital)->where('c.provider',$provider)
            ->where('c.period_year',$filters['year'])->where('c.is_current',1)->where('c.rule_version',self::ruleVersion());
        if ($filters['service'] !== '') $builder->where('c.service',$filters['service']);
        if ($filters['month']) {
            $start=sprintf('%04d-%02d-01',$filters['year'],$filters['month']);
            $builder->where('c.discharge_date >=',$start)->where('c.discharge_date <',date('Y-m-d',strtotime($start.' +1 month')));
        }
        return $builder;
    }

    public function queue(string $hospital, string $provider, array $filters): array
    {
        $builder=$this->scope($hospital,$provider,$filters);
        $category=$filters['category'];
        $predicate='f.check_id = c.check_id';
        if ($category !== '') $predicate.=' AND f.category = '.$this->db->escape($category);
        if ($category === 'topup') $predicate.=" AND f.entry_status = 'Belum di entry'";
        if ($category !== '') $builder->where('EXISTS (SELECT 1 FROM '.self::FINDINGS.' f WHERE '.$predicate.')',null,false);
        $allRows = !empty($filters['allRows']);
        $term = $filters['q'] ?? '';
        // A full local table can derive its total from the rows it already needs.
        $recordsTotal = $allRows && $term === '' ? 0 : (clone $builder)->countAllResults();
        if ($term !== '') {
            $builder->groupStart()->like('c.sep', $term);
            foreach (['nama_pasien','mrn','discharge_date','dpjp','los','inacbg','sl'] as $field) {
                $expression = "JSON_EXTRACT(c.episode_json, '$." . $field . "')";
                if ($this->db->DBDriver !== 'SQLite3') $expression = 'JSON_UNQUOTE(' . $expression . ')';
                $builder->orLike($expression, $term);
            }
            $builder->groupEnd();
        }
        if ($allRows) {
            $checks=$builder->select('c.check_id,c.sep,c.episode_json,c.checked_at,c.rule_version')->orderBy('c.sep')->get()->getResultArray();
            $recordsFiltered=count($checks);
            if ($term === '') $recordsTotal=$recordsFiltered;
            $more=false;
        } else {
            $recordsFiltered = $term === '' ? $recordsTotal : (clone $builder)->countAllResults();
            if ($filters['after'] !== '') $builder->where('c.sep >',$filters['after']);
            $length = $filters['length'] ?? 25;
            $checks=$builder->select('c.check_id,c.sep,c.episode_json,c.checked_at,c.rule_version')->orderBy('c.sep')
                ->limit(isset($filters['length']) ? $length : $length + 1, $filters['start'] ?? 0)->get()->getResultArray();
            $more=count($checks)>$length;
            $checks=array_slice($checks,0,$length);
        }
        $byCheck=[];
        if ($checks) foreach ($this->db->table(self::FINDINGS)
            ->select('check_id,finding_id,category,rule_code,title,note,entry_status,review_status')
            ->whereIn('check_id',array_column($checks,'check_id'))->orderBy('category')->orderBy('rule_code')->get()->getResultArray() as $finding) $byCheck[$finding['check_id']][]=$finding;
        $rows=[];
        foreach ($checks as $check) {
            $row=json_decode($check['episode_json'],true,512,JSON_THROW_ON_ERROR);
            $row['findings']=$byCheck[$check['check_id']] ?? [];
            $row['checked_at']=$check['checked_at']; $row['rule_version']=$check['rule_version'];
            $rows[]=$row;
        }
        if ($rows) {
            $tariffBuilder=$this->db->table('dt01_bpjs_ur_dt')->select('sep,mrn,admission_date,discharge_date,tarif_rs,total_tarif,idrg_total_tarif,selisih_inacbg,flag_inacbg,selisih_idrg,flag_idrg')
                ->where('kode_rs',$hospital)->groupStart();
            // Keep each IN predicate below MariaDB's large-list conversion threshold.
            // OR groups retain exactly the same SEP membership in one scoped query.
            foreach (array_chunk(array_values(array_unique(array_column($rows,'sep'))), 500) as $index => $seps) {
                if ($index === 0) $tariffBuilder->whereIn('sep',$seps);
                else $tariffBuilder->orWhereIn('sep',$seps);
            }
            $tariffs=$tariffBuilder->groupEnd()->get()->getResultArray();
            $map=[];
            foreach ($tariffs as $tariff) $map[json_encode([$tariff['sep'],$tariff['mrn'],$tariff['admission_date'],$tariff['discharge_date']])]=$tariff;
            foreach ($rows as &$row) {
                $key=json_encode([$row['sep'],$row['mrn'],$row['admission_date'],$row['discharge_date']]);
                if (isset($map[$key])) $row=array_replace($row,$map[$key]);
            }
            unset($row);
        }
        return ['rows'=>$rows,'next'=>$more ? end($checks)['sep'] : '','history'=>[], 'storedResults'=>true,
            'recordsTotal'=>$recordsTotal,'recordsFiltered'=>$recordsFiltered];
    }

    public function setStatus(string $hospital, string $provider, string $id, string $status, string $actor): bool
    {
        if (!isset(self::STATUSES[$status]) || !preg_match('/^[a-f0-9]{64}$/D',$id) || $actor==='') throw new \InvalidArgumentException('Status review tidak valid.');
        $this->requireReady();
        $check=$this->db->table(self::FINDINGS.' f')->join(self::CHECKS.' c','c.check_id=f.check_id')
            ->select('f.finding_id,f.check_id,c.input_hash,c.rule_version')->where('f.finding_id',$id)->where('c.kode_rs',$hospital)->where('c.provider',$provider)
            ->where('c.is_current',1)->where('c.rule_version',self::ruleVersion())->get()->getRowArray();
        if (!$check) throw new \DomainException('Temuan sudah berubah atau tidak tersedia dalam cakupan akun.');
        $predicate='EXISTS (SELECT 1 FROM '.self::CHECKS.' c WHERE c.check_id = '.$this->db->escape($check['check_id'])
            .' AND c.input_hash = '.$this->db->escape($check['input_hash']).' AND c.rule_version = '.$this->db->escape($check['rule_version']).' AND c.is_current = 1)';
        return $this->db->table(self::FINDINGS)->where('finding_id',$id)->where($predicate,null,false)->update(['review_status'=>$status,'reviewed_by'=>$actor,'reviewed_at'=>date('Y-m-d H:i:s')]);
    }

    public function trend(string $hospital,string $provider,int $year,string $service): array
    {
        $scope=$this->scope($hospital,$provider,['year'=>$year,'month'=>0,'service'=>$service]);
        $monthSql="SUBSTR(c.discharge_date, 6, 2)";
        $months=[];
        foreach ($scope->select($monthSql.' AS month, COUNT(*) AS episodes',false)->groupBy($monthSql,false)->get()->getResultArray() as $row) {
            $months[(int)$row['month']]=['episodes'=>(int)$row['episodes']];
        }
        $rows=$this->scope($hospital,$provider,['year'=>$year,'month'=>0,'service'=>$service])
            ->join(self::FINDINGS.' f','f.check_id=c.check_id')->select($monthSql.' AS month, f.category, COUNT(DISTINCT c.check_id) AS total',false)
            ->where("(f.category <> 'topup' OR f.entry_status = 'Belum di entry')",null,false)->groupBy($monthSql,false)->groupBy('f.category')->get()->getResultArray();
        foreach ($rows as $row) $months[(int)$row['month']][$row['category']]=(int)$row['total'];
        return $months;
    }
}
