<?php
namespace Modules\Ur\Models;

use Modules\Ur\Services\EpisodeReview;

class InternalReviewModel extends DataeklaimModel
{
    private $episodeEvaluator;
    private $auditEvaluator;
    private $topupEvaluator;
    private $inspectionVersion;

    private function sourceEpisodes(string $hospital, int $year, string $service = '')
    {
        return $this->scoped($hospital,$year,$service)
            ->select('a.sep,a.mrn,a.nama_pasien,a.dpjp,a.admission_date,a.discharge_date,a.ptd,a.diaglist,a.proclist,a.inacbg,
                a.vent_hour,a.los,a.sl,a.icu_indikator,a.icu_los,a.tarif_rs,a.total_tarif,a.idrg_total_tarif,
                a.selisih_inacbg,a.flag_inacbg,a.selisih_idrg,a.flag_idrg,a.in_sp,a.in_sr,a.in_si,a.in_sd,a.c2')
            ->where('a.sep !=','')->orderBy('a.sep')->orderBy('a.discharge_date','DESC')->orderBy('a.mrn');
    }

    private function evaluateEpisode(array $row, array $claim): array
    {
        if ($this->episodeEvaluator === null) {
            $this->episodeEvaluator=new EpisodeReview();
            $this->auditEvaluator=(new AuditkodingModel($this->db))->reviewEvaluator();
            $this->topupEvaluator=(new TopupModel($this->db))->reviewEvaluator();
        }
        return array_merge($this->episodeEvaluator->findings($row),($this->auditEvaluator)($row),($this->topupEvaluator)($row),$this->episodeEvaluator->claimFindings($claim));
    }

    public function refreshImportedEpisode(string $hospital, string $provider, string $sep, ?string $dischargeDate): void
    {
        $store=new ReviewFindingModel($this->db);
        $store->requireReady();
        // Preserve imports with missing dates; no reporting year may be invented.
        if ($dischargeDate===null || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})/',$dischargeDate,$parts)
            || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1])) return;
        $year=(int)$parts[1];
        $row=$this->sourceEpisodes($hospital,$year)->where('a.sep',$sep)->get(1)->getRowArray();
        if (!$row) return;
        $claim=$this->history($provider,[$row])[$sep] ?? [];
        if ($this->inspectionVersion===null) $this->inspectionVersion=ReviewFindingModel::ruleVersion();
        $store->saveCheck($hospital,$provider,$year,$row,$this->evaluateEpisode($row,$claim),ReviewFindingModel::inputHash($row,$claim),$this->inspectionVersion,$claim);
    }

    public function queue(string $hospital, string $provider, array $filters): array
    {
        $result = (new ReviewFindingModel($this->db))->queue($hospital,$provider,$filters);
        $result['history'] = $this->history($provider,$result['rows']);
        return $result;
    }

    public function trend(string $hospital, string $provider, int $year, string $service): array
    {
        return (new ReviewFindingModel($this->db))->trend($hospital,$provider,$year,$service);
    }

    private function applyReviewSelection($builder, string $hospital, string $provider, int $year, string $selection, string $version)
    {
        if (!in_array($selection, ['unsynced', 'synced', 'all'], true)) throw new \InvalidArgumentException('Pilihan status temuan tidak valid.');
        if ($selection === 'all') return $builder;
        $checked = $this->db->table(ReviewFindingModel::CHECKS . ' AS review_check')->select('1', false)
            ->where('review_check.kode_rs', $hospital)->where('review_check.provider', $provider)
            ->where('review_check.period_year', $year)->where('review_check.sep = a.sep', null, false)
            ->where('review_check.is_current', 1)->where('review_check.rule_version', $version)->getCompiledSelect();
        return $builder->where(($selection === 'unsynced' ? 'NOT EXISTS (' : 'EXISTS (') . $checked . ')', null, false);
    }

    public function automatedReviewPlan(string $hospital, int $year, string $provider = '', string $selection = 'all'): array
    {
        if ($year < 2014 || $year > (int)date('Y')) throw new \InvalidArgumentException('Tahun temuan tidak valid.');
        (new ReviewFindingModel($this->db))->requireReady();
        $builder = $this->scoped($hospital, $year)->where('a.sep !=', '');
        $builder = $this->applyReviewSelection($builder, $hospital, $provider, $year, $selection, ReviewFindingModel::ruleVersion());
        $total = (int)$builder->select('COUNT(DISTINCT a.sep) AS total', false)->get()->getRow()->total;
        return $total ? [['year' => $year, 'total' => $total]] : [];
    }

    public function buildPlan(string $hospital, int $year, string $service): int
    {
        (new ReviewFindingModel($this->db))->requireReady();
        return (int)$this->scoped($hospital,$year,$service)->where('a.sep !=','')->select('COUNT(DISTINCT a.sep) AS total',false)->get()->getRow()->total;
    }

    public function buildBatch(string $hospital, string $provider, int $year, string $service, string $after, string $selection = 'all'): array
    {
        $store=new ReviewFindingModel($this->db);
        $store->requireReady();
        $builder=$this->sourceEpisodes($hospital,$year,$service);
        $version=ReviewFindingModel::ruleVersion();
        $builder=$this->applyReviewSelection($builder,$hospital,$provider,$year,$selection,$version);
        if ($after!=='') $builder->where('a.sep >',$after);
        $raw=$builder->limit(101)->get()->getResultArray();
        $more=count($raw)>100;
        $raw=array_slice($raw,0,100);
        $episodes=[];
        foreach ($raw as $row) if (!isset($episodes[$row['sep']])) $episodes[$row['sep']]=$row;
        $history=$this->history($provider,array_values($episodes));
        $existing=$store->existing($hospital,$provider,$year,array_keys($episodes));
        $computed=0;
        foreach ($episodes as $row) {
            $claim=$history[trim($row['sep'])] ?? [];
            $hash=ReviewFindingModel::inputHash($row,$claim);
            $old=$existing[ReviewFindingModel::key($hospital,$provider,$year,$row['sep'])] ?? null;
            if ($old && $old['input_hash']===$hash && $old['rule_version']===$version && (int)$old['is_current']===1) continue;
            $findings=$this->evaluateEpisode($row,$claim);
            $store->saveCheck($hospital,$provider,$year,$row,$findings,$hash,$version,$claim);
            ++$computed;
        }
        return ['processed'=>count($episodes),'computed'=>$computed,'next'=>$more && $raw ? (string)end($raw)['sep'] : ''];
    }

    private function history(string $provider, array $rows): array
    {
        if ($provider === '' || !$rows) return [];

        $history = [];
        $results = $this->db->table('dt01_bpjs_pending_klaim')
            ->select('NOSEP AS sep, STATUS AS status, ALGORITMA AS reason, KETERANGAN_VERIFIKASI AS verification_note, TGLVERIF AS verified_at')
            ->where('KODEPPK', $provider)->whereIn('NOSEP', array_values(array_unique(array_column($rows, 'sep'))))
            ->orderBy('TGLVERIF', 'DESC')->get()->getResultArray();
        foreach ($results as $entry) {
            $history[$entry['sep']][] = $entry;
        }
        return $history;
    }
}
