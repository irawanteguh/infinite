<?php
namespace Modules\Developer\Libraries;

use Config\Database;
use Modules\Qi\Libraries\AssessmentPeriod;

/** Read IMUT only; all writes use the explicitly configured Infinite connection. */
class QiSync
{
    private $source;
    private $target;
    private $group;
    private $org;
    private $actor;
    private const TABLES = ['dt01_qi_indikator_ms', 'dt01_qi_indikator_hd', 'dt01_qi_indikator_it', 'dt01_qi_penilaian_harian'];

    public function __construct(string $group, string $org, string $actor, $source = null, $target = null)
    {
        if ($group === '' || $org === '' || $actor === '') throw new \DomainException('Scope organisasi tidak tersedia.');
        $this->group = $group; $this->org = $org; $this->actor = $actor;
        $this->source = $source ?: $this->connect('default', '192.168.200.79', 'imut');
        $this->target = $target ?: $this->connect('tests', '10.12.120.58', 'infinite');
    }

    private function connect(string $group, string $host, string $database)
    {
        $prefix = 'database.' . $group . '.';
        if ((string) env($prefix . 'hostname') !== $host || (string) env($prefix . 'database') !== $database) {
            throw new \DomainException('Konfigurasi koneksi ' . $group . ' tidak sesuai arah IMUT → Infinite.');
        }
        return Database::connect([
            'DSN'=>'', 'hostname'=>$host, 'database'=>$database,
            'username'=>(string) env($prefix.'username'), 'password'=>(string) env($prefix.'password'),
            'DBDriver'=>'MySQLi', 'DBPrefix'=>'', 'pConnect'=>false, 'DBDebug'=>false,
            'charset'=>'utf8mb4', 'DBCollat'=>'utf8mb4_unicode_ci', 'port'=>(int) env($prefix.'port',3306),
        ], false);
    }

    private function rows($db, string $sql, array $bindings = []): array
    {
        $result = $db->query($sql, $bindings);
        if (!$result) throw new \RuntimeException('Query sinkronisasi gagal.');
        return array_map(static function ($row) { return array_change_key_case($row, CASE_LOWER); }, $result->getResultArray());
    }

    private function scoped(string $table)
    {
        return $this->target->table($table)->where('group_id', $this->group)->where('org_id', $this->org);
    }

    public function options(): array
    {
        $data = [
            'sourceUnits'=>$this->rows($this->source, "SELECT id_instansi id, nama_instansi name FROM instansi WHERE aktif='1' ORDER BY nama_instansi"),
            'departments'=>$this->rows($this->target, "SELECT department_id id, department name FROM dt01_gen_department_ms WHERE group_id=? AND org_id=? AND active='1' ORDER BY department", [$this->group,$this->org]),
            'periods'=>$this->rows($this->target, "SELECT periode_id id,tahun name FROM dt01_qi_periode_mutu WHERE group_id=? AND org_id=? AND active='1' ORDER BY tahun DESC", [$this->group,$this->org]),
            'indicators'=>$this->rows($this->target, "SELECT i.indikator_id id,i.indikator name,i.frekuensi_id frequency_id,f.frekuensi frequency FROM dt01_qi_indikator_ms i LEFT JOIN dt01_qi_frekuensi_ms f ON f.frekuensi_id=i.frekuensi_id AND f.active='1' WHERE i.group_id=? AND i.org_id=? AND i.active='1' ORDER BY i.indikator", [$this->group,$this->org]),
        ];
        foreach (['types'=>['jenis_indikator','jenis'], 'frequencies'=>['frekuensi','frekuensi'], 'units'=>['satuan','satuan']] as $key=>$master) {
            $data[$key] = $this->rows($this->target, 'SELECT '.$master[0].'_id id, '.$master[1].' name FROM dt01_qi_'.$master[0]."_ms WHERE active='1' ORDER BY ".$master[1]);
        }
        // Use the same target comparison master as Master Indikator.
        $data['directions'] = $this->rows($this->target, "SELECT 'H' value,'Higher is Better' label UNION ALL SELECT 'L','Lower is Better' UNION ALL SELECT 'R','Range'");
        return $data;
    }

    public function updateFrequency(string $indicator,string $frequency,string $expected): array
    {
        if($indicator==='' || $frequency==='' || strlen($indicator)>36 || strlen($frequency)>36 || strlen($expected)>36) throw new \DomainException('Pilih indikator tujuan dan frekuensi laporan.');
        $choices=$this->rows($this->target,"SELECT frekuensi FROM dt01_qi_frekuensi_ms WHERE frekuensi_id=? AND active='1'",[$frequency]);
        if(count($choices)!==1) throw new \DomainException('Frekuensi laporan tidak tersedia atau tidak aktif.');
        $lock='syncqi:'.substr(hash('sha256',$this->group.':'.$this->org),0,48);
        $locked=$this->target->DBDriver==='MySQLi'?$this->rows($this->target,'SELECT GET_LOCK(?, 0) acquired',[$lock]):[['acquired'=>1]];
        if((int)($locked[0]['acquired']??0)!==1) throw new \DomainException('Sinkronisasi organisasi sedang berjalan. Coba kembali.');
        $started=false;
        try {
            if(!$this->target->transBegin()) throw new \RuntimeException('Transaksi tidak tersedia.');
            $started=true;
            $master=$this->record('dt01_qi_indikator_ms',['indikator_id'=>$indicator],true);
            if(!$master || $master['active']!=='1') throw new \DomainException('Indikator tujuan tidak tersedia dalam organisasi ini.');
            if((string)($master['frekuensi_id']??'')!==$expected) throw new \DomainException('Frekuensi master berubah. Muat ulang halaman sebelum memperbarui.');
            if((string)($master['frekuensi_id']??'')!==$frequency) {
                $ok=$this->scoped('dt01_qi_indikator_ms')->where('indikator_id',$indicator)->update(['frekuensi_id'=>$frequency,'last_update_by'=>$this->actor,'last_update_date'=>date('Y-m-d H:i:s')]);
                if(!$ok) throw new \RuntimeException('Pembaruan frekuensi gagal.');
            }
            if(!$this->target->transStatus() || !$this->target->transCommit()) throw new \RuntimeException('Pembaruan frekuensi gagal.');
            $started=false;
            return ['id'=>$indicator,'frequency_id'=>$frequency,'frequency'=>$choices[0]['frekuensi']];
        } finally {
            if($started) $this->target->transRollback();
            if($this->target->DBDriver==='MySQLi') $this->target->query('SELECT RELEASE_LOCK(?)',[$lock]);
        }
    }

    public function context(array $input): array
    {
        foreach (['source_unit','department','period','pic'] as $key) {
            if (!isset($input[$key]) || !is_string($input[$key]) || $input[$key] === '' || strlen($input[$key]) > 36) throw new \DomainException('Lengkapi unit sumber, unit tujuan, periode, dan PIC.');
        }
        if (!ctype_digit($input['source_unit'])) throw new \DomainException('Unit IMUT tidak valid.');
        $units = $this->rows($this->source, "SELECT id_instansi FROM instansi WHERE id_instansi=? AND aktif='1'", [$input['source_unit']]);
        $department = $this->scoped('dt01_gen_department_ms')->where('department_id',$input['department'])->where('active','1')->countAllResults();
        $period = $this->rows($this->target, "SELECT tahun FROM dt01_qi_periode_mutu WHERE group_id=? AND org_id=? AND periode_id=? AND active='1'", [$this->group,$this->org,$input['period']]);
        $pic = $this->scoped('dt01_gen_user_data')->where('department_id',$input['department'])->where('user_id',$input['pic'])->where('active','1')->countAllResults();
        if (!$units || !$department || count($period) !== 1 || !$pic || !preg_match('/\A(?:19|20|21)\d{2}\z/', (string)$period[0]['tahun'])) throw new \DomainException('Unit, periode, atau PIC tidak tersedia dalam organisasi ini.');
        $input['year'] = (string)$period[0]['tahun'];
        return array_intersect_key($input, array_flip(['source_unit','department','period','pic','year']));
    }

    public function users(string $department): array
    {
        return $this->rows($this->target, "SELECT user_id id,name FROM dt01_gen_user_data WHERE group_id=? AND org_id=? AND department_id=? AND active='1' ORDER BY name", [$this->group,$this->org,$department]);
    }

    public function sourceIndicators(array $context): array
    {
        $unit=$context['source_unit']; $year=$context['year'];
        $ids = $this->rows($this->source, "SELECT DISTINCT id_indikator FROM data_indikator WHERE id_instansi=? AND tgl>=? AND tgl<? UNION SELECT id_indikator FROM indikator WHERE id_instansi=? AND tahun=? AND aktif='1' UNION SELECT id_indikator FROM kamus_indikator_unit WHERE id_instansi=? AND tahun=? AND aktif='1' UNION SELECT id_indikator FROM analisa_rencana WHERE id_instansi=? AND tahun=? AND aktif=1", [$unit,$year.'-01-01',((int)$year+1).'-01-01',$unit,$year,$unit,$year,$unit,$year]);
        if (count($ids)>500) throw new \DomainException('Terlalu banyak indikator dalam satu unit/periode.');
        if (!$ids) return [];
        $fields='id_indikator,nama_indikator,`do` definisi,numerator,denominator,target';
        $local=$this->rows($this->source,"SELECT ".$fields." FROM indikator WHERE id_instansi=? AND tahun=? AND aktif='1'",[$unit,$year]);
        $global=$this->rows($this->source,"SELECT ".$fields." FROM indikator_ms WHERE id_indikator IN (".implode(',',array_fill(0,count($ids),'?')).") AND aktif='1'",array_column($ids,'id_indikator'));
        $dictionary=$this->rows($this->source,"SELECT id_indikator,periode_pengumpulan,periode_analisis FROM kamus_indikator_unit WHERE id_instansi=? AND tahun=? AND aktif='1'",[$unit,$year]);
        $patterns=$this->rows($this->source,'SELECT id_indikator,COUNT(*) records,COUNT(DISTINCT tgl) days,COUNT(DISTINCT SUBSTR(tgl,1,7)) months FROM data_indikator WHERE id_instansi=? AND tgl>=? AND tgl<? GROUP BY id_indikator',[$unit,$year.'-01-01',((int)$year+1).'-01-01']);
        $byDictionary=[];
        foreach($dictionary as $row) $byDictionary[$row['id_indikator']][]=$row;
        $byPattern=array_column($patterns,null,'id_indikator');
        $byLocal=[]; $byGlobal=[];
        foreach($local as $row) $byLocal[$row['id_indikator']][]=$row;
        foreach($global as $row) $byGlobal[$row['id_indikator']][]=$row;
        $out=[];
        foreach ($ids as $id) {
            $rows=$byLocal[$id['id_indikator']]??($byGlobal[$id['id_indikator']]??[]);
            if(count($rows)!==1) {
                $out[]=['id_indikator'=>$id['id_indikator'],'nama_indikator'=>'Indikator IMUT #'.$id['id_indikator'],'target'=>null,
                    'source_error'=>'Definisi sumber hilang atau ganda. Petakan ke master Infinite yang sudah ada; pembuatan master baru diblokir.'];
            } else $out[]=$rows[0]+['source_error'=>''];
        }
        foreach($out as &$row) {
            $row+=self::frequencySuggestion($byDictionary[$row['id_indikator']]??[]);
            $row['input_pattern']=$byPattern[$row['id_indikator']]??['records'=>0,'days'=>0,'months'=>0];
        }
        unset($row);
        return $out;
    }

    public static function frequencySuggestion(array $dictionary): array
    {
        $collection=[]; $analysis=[];
        foreach($dictionary as $row) {
            $value=trim((string)($row['periode_pengumpulan']??''));
            if($value!=='') $collection[]=$value;
            $value=trim((string)($row['periode_analisis']??''));
            if($value!=='') $analysis[]=$value;
        }
        $collection=array_values(array_unique($collection)); $analysis=array_values(array_unique($analysis));
        $values=$collection?:$analysis; $suggestions=[]; $ambiguous=false;
        $known=[
            'harian'=>'Harian','setiap hari'=>'Harian','1 hari'=>'Harian',
            'bulanan'=>'Bulanan','setiap bulan'=>'Bulanan','1 bulan'=>'Bulanan','perbulan'=>'Bulanan','per bulan'=>'Bulanan','1 (satu) bulan'=>'Bulanan',
            'triwulan'=>'Triwulanan','triwulanan'=>'Triwulanan','3 bulan'=>'Triwulanan','setiap tiga bulan'=>'Triwulanan',
            'semester'=>'Semester','semesteran'=>'Semester','6 bulan'=>'Semester','setiap enam bulan'=>'Semester',
            'tahunan'=>'Tahunan','setiap tahun'=>'Tahunan','1 tahun'=>'Tahunan','12 bulan'=>'Tahunan',
        ];
        foreach($values as $value) {
            $key=preg_replace('/\s+/u',' ',mb_strtolower(trim($value)));
            if(!isset($known[$key])) { $ambiguous=true; continue; }
            $suggestions[]=$known[$key];
        }
        $suggestions=array_values(array_unique($suggestions));
        $suggestion=!$ambiguous && count($suggestions)===1?$suggestions[0]:null;
        return ['frequency_suggestion'=>$suggestion,'frequency_basis'=>$suggestion?($collection?'Periode pengumpulan kamus IMUT':'Periode analisis kamus IMUT'):null,
            'collection_periods'=>$collection,'analysis_periods'=>$analysis];
    }

    public function candidates(array $input): array
    {
        $context=$this->context($input);
        return ['context'=>$context,'indicators'=>$this->sourceIndicators($context)];
    }

    public static function stableId(string $key): string
    {
        $hash=hash('sha256',$key);
        return substr($hash,0,8).'-'.substr($hash,8,4).'-'.substr($hash,12,4).'-'.substr($hash,16,4).'-'.substr($hash,20,12);
    }

    private function identity(string $key): string
    {
        return self::stableId('syncqi:imut:'.$this->group.':'.$this->org.':'.$key);
    }

    public static function fingerprint($value): string
    {
        return hash('sha256',json_encode($value,JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR));
    }

    private function record(string $table, array $where, bool $lock=false): ?array
    {
        if (!in_array($table,self::TABLES,true)) throw new \LogicException('Tabel tidak diizinkan.');
        $query=$this->scoped($table)->where($where)->getCompiledSelect();
        if ($lock && $this->target->DBDriver==='MySQLi') $query.=' FOR UPDATE';
        $rows=$this->rows($this->target,$query);
        if (count($rows)>1) throw new \DomainException('Data tujuan ganda pada '.$table.'. Sinkronisasi dihentikan.');
        return $rows[0]??null;
    }

    private function operation(string $table, array $where, array $data, bool $replace, bool $reactivate = false): array
    {
        $before=$this->record($table,$where);
        $inactive=$before && (string)($before['active']??'1')!=='1';
        $reactivating=$inactive && $reactivate && ($data['active']??null)==='1';
        $blocked=$inactive && !$reactivating;
        $changes=[];
        foreach ($data as $key=>$value) {
            if (!$before || self::comparable($key,$before[$key]) !== self::comparable($key,$value)) $changes[$key]=['before'=>$before[$key]??null,'after'=>$value];
        }
        $onlyActivation=$reactivating && array_keys($changes)===['active'];
        $action=$blocked?'conflict':(!$before?'insert':(!$changes?'same':(($replace || $onlyActivation)?'update':'conflict')));
        return compact('table','where','data','before','changes','action','blocked','reactivating');
    }

    private static function comparable(string $field,$value)
    {
        if ($value===null) return null;
        $value=(string)$value;
        if (in_array($field,['target','numerator','denumerator'],true) && preg_match('/\A-?\d+(?:\.\d+)?\z/',$value)) {
            if(strpos($value,'.')!==false) $value=rtrim(rtrim($value,'0'),'.');
            $value=ltrim($value,'0');
            return $value===''?'0':$value;
        }
        return $value;
    }

    public function preview(array $input, array $mapping, bool $replace, bool $reactivate = false): array
    {
        $context=$this->context($input);
        $sources=array_column($this->sourceIndicators($context),null,'id_indikator');
        if (!$mapping || count($mapping)>500) throw new \DomainException('Pilih minimal satu indikator.');
        $items=[]; $seen=[]; $seenSources=[];
        foreach ($mapping as $map) {
            if (is_array($map)) foreach ($map as $value) if(!is_string($value) || strlen($value)>100) throw new \DomainException('Nilai pemetaan tidak valid.');
            if (!is_array($map) || ($map['source']??'')==='' || !isset($sources[(string)($map['source']??'')])) throw new \DomainException('Pemetaan indikator sumber tidak valid.');
            if(isset($seenSources[$map['source']])) throw new \DomainException('Indikator sumber dipilih lebih dari sekali.');
            $seenSources[$map['source']]=true;
            $source=$sources[(string)$map['source']];
            $targetId=(string)($map['target']??'');
            $new=$targetId==='new';
            if ($new) {
                if($source['source_error']!=='') throw new \DomainException($source['source_error']);
                $targetId=$this->identity('master:'.$context['source_unit'].':'.$map['source'].':'.$context['year']);
                $master=$this->newMaster($map,$source,$targetId);
            } else {
                $master=$this->record('dt01_qi_indikator_ms',['indikator_id'=>$targetId]);
                if (!$master || $master['active']!=='1') throw new \DomainException('Indikator tujuan tidak tersedia.');
            }
            if (isset($seen[$targetId])) throw new \DomainException('Dua indikator sumber tidak boleh diarahkan ke indikator tujuan yang sama.');
            $seen[$targetId]=true;
            $frequencyChange=false;
            $frequency=$this->rows($this->target,"SELECT frekuensi FROM dt01_qi_frekuensi_ms WHERE frekuensi_id=? AND active='1'",[$master['frekuensi_id']]);
            if (!$new && count($frequency)!==1 && ($map['frequency']??'')!=='') {
                $frequency=$this->rows($this->target,"SELECT frekuensi FROM dt01_qi_frekuensi_ms WHERE frekuensi_id=? AND active='1'",[$map['frequency']]);
                if(count($frequency)===1) {
                    $master['frekuensi_id']=$map['frequency'];
                    $frequencyChange=true;
                }
            }
            if (count($frequency)!==1) throw new \DomainException('Frekuensi indikator tujuan "'.$master['indikator'].'" belum diatur atau tidak aktif. Pilih Frekuensi pada pemetaan Sync QI untuk dilengkapi melalui preview, atau edit di QI → Master Indikator lalu muat ulang halaman sinkronisasi. Jika ingin menyalin sebagai master baru, pilih Buat indikator baru dan tentukan frekuensinya.');
            $frequency=mb_strtolower(trim($frequency[0]['frekuensi']));
            AssessmentPeriod::periods($frequency,$context['year']);
            $headers=$this->rows($this->target,"SELECT transaksi_id FROM dt01_qi_indikator_hd WHERE group_id=? AND org_id=? AND department_id=? AND periode_id=? AND indikator_id=?",[$this->group,$this->org,$context['department'],$context['period'],$targetId]);
            if (count($headers)>1) throw new \DomainException('Pengajuan indikator tujuan ganda.');
            $reference=$headers[0]['transaksi_id']??$this->identity('header:'.$context['department'].':'.$context['period'].':'.$targetId);
            $target=trim((string)($map['value']??''));
            if (!preg_match('/\A-?\d{1,10}\z/',$target)) throw new \DomainException('Target numerik wajib bilangan bulat maksimal 10 digit sesuai skema tujuan.');
            $ops=[];
            // A reused master is also locked and checked for changes since preview.
            $masterOp=$this->operation('dt01_qi_indikator_ms',['indikator_id'=>$targetId],$new?$master:($frequencyChange?['frekuensi_id'=>$master['frekuensi_id']]:[]),$frequencyChange,$reactivate);
            if($masterOp['action']==='conflict' && !$masterOp['blocked']) throw new \DomainException('Master hasil sinkronisasi sudah ada dengan definisi berbeda. Pilih master tersebut sebagai tujuan untuk mempertahankan definisinya, atau perbarui melalui Master Indikator.');
            $ops[]=$masterOp;
            $ops[]=$this->operation('dt01_qi_indikator_hd',['transaksi_id'=>$reference],[
                'periode_id'=>$context['period'],'department_id'=>$context['department'],'indikator_id'=>$targetId,
                'target'=>$target,'pic'=>$context['pic'],'active'=>'1',
            ],$replace,$reactivate);
            $daily=$this->rows($this->source,"SELECT tgl tanggal,CASE WHEN COUNT(n)=COUNT(*) THEN SUM(n) ELSE NULL END numerator,CASE WHEN COUNT(d)=COUNT(*) THEN SUM(d) ELSE NULL END denumerator FROM data_indikator WHERE id_instansi=? AND id_indikator=? AND tgl>=? AND tgl<? GROUP BY tgl ORDER BY tgl",[$context['source_unit'],$map['source'],$context['year'].'-01-01',((int)$context['year']+1).'-01-01']);
            $analysis=$this->rows($this->source,"SELECT id,bulan,tw,analisa,rencana FROM analisa_rencana WHERE id_instansi=? AND id_indikator=? AND tahun=? AND aktif=1 ORDER BY bulan,tw,id",[$context['source_unit'],$map['source'],$context['year']]);
            if ($frequency==='harian') foreach ($daily as $day) {
                foreach (['numerator','denumerator'] as $field) if ($day[$field]!==null && strlen(ltrim(ltrim((string)$day[$field],'-'),'0'))>16) throw new \DomainException('Nilai harian melebihi presisi decimal(20,4) tujuan.');
            }
            if ($frequency==='harian') {
                $targetDays=$this->rows($this->target,'SELECT tanggal FROM dt01_qi_penilaian_harian WHERE group_id=? AND org_id=? AND referensi_id=? AND tanggal>=? AND tanggal<?',[$this->group,$this->org,$reference,$context['year'].'-01-01',((int)$context['year']+1).'-01-01']);
                $sourceDates=array_column($daily,'tanggal');
                foreach($targetDays as $day) if(!in_array($day['tanggal'],$sourceDates,true)) throw new \DomainException('Tujuan memiliki penilaian harian yang tidak ada pada sumber. Rekonsiliasi diperlukan agar rekap bulanan tetap konsisten.');
            }
            $values=self::aggregate($daily,$analysis,$frequency,(int)$context['year']);
            foreach ($values['monthly'] as $month=>$value) {
                $where=['referensi_id'=>$reference,'bulan'=>(string)$month];
                $ops[]=$this->operation('dt01_qi_indikator_it',$where,array_merge($where,['indikator_id'=>$targetId,'active'=>'1'],$value),$replace,$reactivate);
            }
            if ($frequency==='harian') foreach ($daily as $day) {
                $where=['referensi_id'=>$reference,'tanggal'=>$day['tanggal']];
                $ops[]=$this->operation('dt01_qi_penilaian_harian',$where,array_merge($where,[
                    'numerator'=>$day['numerator'],'denumerator'=>$day['denumerator'],
                ]),$replace);
            }
            $affected=$frequencyChange?$this->scoped('dt01_qi_indikator_hd')->where('indikator_id',$targetId)->where('active','1')->countAllResults():0;
            $items[]=['frequencyChange'=>$frequencyChange,'affectedAssignments'=>$affected,
                'frequencyBasis'=>$source['frequency_basis'],'sourceCollection'=>$source['collection_periods'],'sourceAnalysis'=>$source['analysis_periods'],'inputPattern'=>$source['input_pattern'],
                'source'=>(string)$map['source'],'name'=>$source['nama_indikator'],'targetName'=>$master['indikator'],
                'frequency'=>$frequency,'operations'=>$ops,'dailyCount'=>count($daily),'sourceDates'=>array_column($daily,'tanggal'),
                'sourceTarget'=>$source['target'],'target'=>$target,'newMaster'=>$new,
                'definition'=>$new?$master:[]];
        }
        return ['context'=>$context,'items'=>$items,'replace'=>$replace,'reactivate'=>$reactivate,'expires'=>time()+1200];
    }

    private function newMaster(array $map,array $source,string $id): array
    {
        foreach (['type'=>['jenis_indikator','jenis_indikator_id'],'frequency'=>['frekuensi','frekuensi_id'],'unit'=>['satuan','satuan_id']] as $key=>$master) {
            $exists=$this->target->table('dt01_qi_'.$master[0].'_ms')->where($master[1],(string)($map[$key]??''))->where('active','1')->countAllResults();
            if (!$exists) throw new \DomainException('Lengkapi jenis, frekuensi, dan satuan untuk indikator baru.');
        }
        if (!in_array((string)($map['direction']??''),['H','L','R'],true)) throw new \DomainException('Pilih arah target capaian indikator baru.');
        if (mb_strlen($source['nama_indikator'])>1000) throw new \DomainException('Nama indikator melebihi panjang kolom Infinite.');
        return ['indikator_id'=>$id,'indikator'=>$source['nama_indikator'],'definisi'=>$source['definisi'],
            'numerator'=>$source['numerator'],'denumerator'=>$source['denominator'],
            'jenis_indikator_id'=>$map['type'],'frekuensi_id'=>$map['frequency'],'satuan_id'=>$map['unit'],
            'target_capaian'=>$map['direction'],'active'=>'1'];
    }

    /** Aggregate counts in SQL before this step; add using decimal strings to avoid float loss. */
    public static function addInteger($a,$b): ?string
    {
        if ($a===null || $b===null) return null;
        if (!preg_match('/\A-?\d+\z/',(string)$a) || !preg_match('/\A-?\d+\z/',(string)$b)) throw new \DomainException('Numerator/denominator bukan bilangan bulat.');
        $negativeA=substr((string)$a,0,1)==='-'; $negativeB=substr((string)$b,0,1)==='-';
        $a=ltrim(ltrim((string)$a,'-'),'0')?:'0'; $b=ltrim(ltrim((string)$b,'-'),'0')?:'0';
        $negative=$negativeA; $out='';
        if($negativeA===$negativeB) {
            $a=strrev($a); $b=strrev($b); $carry=0;
            for($i=0;$i<max(strlen($a),strlen($b));$i++) { $sum=(int)($a[$i]??0)+(int)($b[$i]??0)+$carry; $out.=($sum%10); $carry=intdiv($sum,10); }
            if($carry) $out.=$carry;
        } else {
            $comparison=strlen($a)<=>strlen($b);
            if($comparison===0) $comparison=strcmp($a,$b);
            if($comparison<0) { $temp=$a; $a=$b; $b=$temp; $negative=$negativeB; }
            $a=strrev($a); $b=strrev($b); $borrow=0;
            for($i=0;$i<strlen($a);$i++) { $difference=(int)$a[$i]-(int)($b[$i]??0)-$borrow; $borrow=$difference<0?1:0; $out.=($difference<0?$difference+10:$difference); }
        }
        $out=ltrim(strrev($out),'0')?:'0';
        if(strlen($out)>20) throw new \DomainException('Agregat melebihi presisi kolom Infinite.');
        return $negative && $out!=='0'?'-'.$out:$out;
    }

    public static function aggregate(array $daily,array $analysis,string $frequency,int $year): array
    {
        AssessmentPeriod::periods($frequency,$year);
        $step=['harian'=>1,'bulanan'=>1,'triwulanan'=>3,'triwulan'=>3,'semester'=>6,'tahunan'=>12,'tahun'=>12][$frequency];
        $out=[];
        foreach($daily as $row) {
            $date=\DateTimeImmutable::createFromFormat('!Y-m-d',(string)$row['tanggal']);
            if(!$date || $date->format('Y-m-d')!==(string)$row['tanggal'] || (int)$date->format('Y')!==$year) throw new \DomainException('Tanggal penilaian sumber tidak valid untuk periode terpilih.');
            $month=(int)substr($row['tanggal'],5,2); $key=sprintf('%02d',(int)(ceil($month/$step)*$step));
            if(!isset($out[$key])) $out[$key]=['numerator'=>'0','denumerator'=>'0','reason'=>null,'rtl'=>null];
            foreach(['numerator','denumerator'] as $field) $out[$key][$field]=self::addInteger($out[$key][$field],$row[$field]);
        }
        $seen=[];
        foreach($analysis as $row) {
            $month=(int)$row['bulan']; $quarter=(int)$row['tw'];
            if($month>=1 && $month<=12 && $quarter===0) { $end=$month; $span=1; $label=sprintf('%04d-%02d',$year,$month); }
            elseif($month===0 && $quarter>=1 && $quarter<=4) { $end=$quarter*3; $span=3; $label=$year.' TW '.$quarter; }
            else throw new \DomainException('Periode alasan/RTL IMUT tidak valid.');
            if($span>$step) throw new \DomainException('Analisa triwulan tidak dapat ditempatkan ke penilaian bulanan/harian. Pilih frekuensi yang sesuai atau rekonsiliasi sumber.');
            if(isset($seen[$label])) throw new \DomainException('Alasan/RTL IMUT ganda pada '.$label.'. Rekonsiliasi sumber diperlukan.');
            $seen[$label]=true;
            $key=sprintf('%02d',(int)(ceil($end/$step)*$step));
            if(!isset($out[$key])) $out[$key]=['numerator'=>null,'denumerator'=>null,'reason'=>null,'rtl'=>null];
            foreach(['analisa'=>'reason','rencana'=>'rtl'] as $from=>$to) if($row[$from]!==null && $row[$from]!=='') {
                $text=$step>$span?'['.$label.'] '.$row[$from]:$row[$from];
                $out[$key][$to]=$out[$key][$to]===null?$text:$out[$key][$to]."\n\n".$text;
            }
        }
        ksort($out);
        // PHP coerces numeric array keys (10–12), so normalize at the caller as well.
        return ['monthly'=>$out];
    }

    public function execute(array $item,array $context): array
    {
        $this->context($context); // Recheck scope and active masters for every batch.
        if($this->target->DBDriver==='MySQLi') {
            $engines=$this->rows($this->target,"SELECT table_name,engine FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('dt01_qi_indikator_ms','dt01_qi_indikator_hd','dt01_qi_indikator_it','dt01_qi_penilaian_harian')");
            if(count($engines)!==4) throw new \DomainException('Tabel tujuan belum lengkap.');
            foreach($engines as $engine) if(strtoupper($engine['engine'])!=='INNODB') throw new \DomainException('Semua tabel tujuan wajib mendukung transaksi InnoDB.');
        }
        $lock='syncqi:'.substr(hash('sha256',$this->group.':'.$this->org),0,48);
        $locked=$this->target->DBDriver==='MySQLi'?$this->rows($this->target,'SELECT GET_LOCK(?, 0) acquired',[$lock]):[['acquired'=>1]];
        if((int)($locked[0]['acquired']??0)!==1) throw new \DomainException('Sinkronisasi organisasi lain sedang berjalan. Coba kembali.');
        $started=false;
        try {
            if (!$this->target->transBegin()) throw new \RuntimeException('Transaksi tidak tersedia.');
            $started=true;
            if($item['frequency']==='harian') {
                $headerOps=array_values(array_filter($item['operations'],static function($op){return $op['table']==='dt01_qi_indikator_hd';}));
                $days=$this->rows($this->target,'SELECT tanggal FROM dt01_qi_penilaian_harian WHERE group_id=? AND org_id=? AND referensi_id=? AND tanggal>=? AND tanggal<?'.($this->target->DBDriver==='MySQLi'?' FOR UPDATE':''),[$this->group,$this->org,$headerOps[0]['where']['transaksi_id'],$context['year'].'-01-01',((int)$context['year']+1).'-01-01']);
                foreach($days as $day) if(!in_array($day['tanggal'],$item['sourceDates'],true)) throw new \DomainException('Data harian tujuan berubah atau memiliki tanggal di luar sumber. Buat preview baru setelah rekonsiliasi.');
            }
            foreach($item['operations'] as $op) {
                if($op['table']==='dt01_qi_indikator_hd') {
                    $headers=$this->rows($this->target,"SELECT transaksi_id FROM dt01_qi_indikator_hd WHERE group_id=? AND org_id=? AND department_id=? AND periode_id=? AND indikator_id=?".($this->target->DBDriver==='MySQLi'?' FOR UPDATE':''),[$this->group,$this->org,$context['department'],$context['period'],$op['data']['indikator_id']]);
                    if(count($headers)>1 || ($headers && $headers[0]['transaksi_id']!==$op['where']['transaksi_id'])) throw new \DomainException('Pengajuan tujuan berubah sejak preview. Buat preview baru.');
                }
                if($op['action']==='conflict') throw new \DomainException('Preview mengandung konflik. Aktifkan pembaruan dan buat preview ulang.');
                $current=$this->record($op['table'],$op['where'],true);
                if(self::fingerprint($current)!==self::fingerprint($op['before'])) throw new \DomainException('Data tujuan berubah sejak preview. Buat preview baru.');
            }
            foreach($item['operations'] as $op) {
                if($op['action']==='same') continue;
                $data=array_merge($op['where'],$op['data']);
                if($op['action']==='insert') {
                    $data['group_id']=$this->group; $data['org_id']=$this->org; $data['created_by']=$this->actor;
                    if($op['table']!=='dt01_qi_penilaian_harian') $data['created_date']=date('Y-m-d H:i:s');
                    if(in_array($op['table'],['dt01_qi_indikator_hd','dt01_qi_indikator_it'],true)) {
                        if($op['table']==='dt01_qi_indikator_hd') $data['status_id']='0';
                        else $data['transaksi_id']=$this->identity('assessment:'.$data['referensi_id'].':'.$data['bulan']);
                    }
                    // first_submitted_at stays NULL: import time is not original submission time.
                    $ok=$this->target->table($op['table'])->insert($data);
                } else $ok=$this->scoped($op['table'])->where($op['where'])->update($data);
                if(!$ok) throw new \RuntimeException('Penyimpanan batch gagal.');
            }
            if(!$this->target->transStatus() || !$this->target->transCommit()) throw new \RuntimeException('Commit sinkronisasi gagal.');
            $started=false;
            return ['source'=>$item['source'],'name'=>$item['name']];
        } finally {
            if($started) $this->target->transRollback();
            if($this->target->DBDriver==='MySQLi') $this->target->query('SELECT RELEASE_LOCK(?)',[$lock]);
        }
    }
}
