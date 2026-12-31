<?php

namespace Modules\Ur\Models;

use CodeIgniter\Model;

class DashboardModel extends Model{
    protected $DBGroup = null;

    function periode(){
        return array_map(static function ($year) {
            return (object) ['periode' => $year];
        }, range((int) date('Y'), 2014));
    }

    function dataraweklaim($koders,$periode, ?array $scope = null, bool $refresh = false){
        $cacheKey = null;
        if ($scope !== null) {
            $cacheKey = 'ur_dashboard_v3_' . \Modules\Klaim\Services\ClaimAnalytics::cacheKey(
                $scope, (string)$koders, '', [], ['year'=>(string)$periode]
            );
            if (!$refresh) {
                $cached = service('cache')->get($cacheKey);
                if (is_array($cached)) return $cached;
            }
        }
        $source = $this->aggregateSource();
        $query = "
                    SELECT
                        LPAD(MONTH(a.discharge_date), 2, '0') AS periode,
                        a.ptd,
                        a.sl,
                        COUNT(*) AS jumlah_kasus,
                        SUM(a.tarif_rs) AS tarif_rs,
                        MIN(a.discharge_date) AS first_discharge,
                        MAX(a.discharge_date) AS last_discharge,
                        SUM(CASE WHEN a.flag_inacbg = 'Lebih rendah' THEN 1 ELSE 0 END) AS negative_cases,
                        SUM(CASE WHEN a.flag_inacbg = 'Lebih tinggi' THEN 1 ELSE 0 END) AS positive_cases,
                        SUM(a.selisih_inacbg) AS selisih_inacbg,
                        SUM(a.selisih_idrg) AS selisih_idrg,
                        SUM(CASE WHEN a.flag_inacbg = 'Lebih rendah' THEN -a.selisih_inacbg ELSE NULL END) AS negative_gap,
                        SUM(CASE WHEN a.ptd = 1 THEN a.los ELSE 0 END) AS total_los,
                        SUM(CASE WHEN a.ptd = 1 AND a.los IS NOT NULL THEN 1 ELSE 0 END) AS los_cases,
                        SUM(CASE WHEN a.ptd = 1 AND a.los < 2 THEN 1 ELSE 0 END) AS short_stay,
                        SUM(CASE WHEN a.ptd = 1 AND a.sl = 'I' AND a.los > 7 THEN 1 ELSE 0 END) AS long_sl1,
                        SUM(CASE WHEN a.ptd = 1 AND a.sl = 'III' AND a.los < 4 THEN 1 ELSE 0 END) AS short_sl3,
                        SUM(a.total_tarif) AS total_tarif,
                        SUM(a.idrg_total_tarif) AS idrg_total_tarif,
                        SUM(a.prosedur_non_bedah) AS prosedur_non_bedah,
                        SUM(a.prosedur_bedah) AS prosedur_bedah,
                        SUM(a.konsultasi) AS konsultasi,
                        SUM(a.tenaga_ahli) AS tenaga_ahli,
                        SUM(a.keperawatan) AS keperawatan,
                        SUM(a.penunjang) AS penunjang,
                        SUM(a.radiologi) AS radiologi,
                        SUM(a.laboratorium) AS laboratorium,
                        SUM(a.pelayanan_darah) AS pelayanan_darah,
                        SUM(a.rehabilitasi) AS rehabilitasi,
                        SUM(a.kamar_akomodasi) AS kamar_akomodasi,
                        SUM(a.rawat_intensif) AS rawat_intensif,
                        SUM(a.obat) AS obat,
                        SUM(a.alkes) AS alkes,
                        SUM(a.bmhp) AS bmhp,
                        SUM(a.sewa_alat) AS sewa_alat,
                        SUM(a.obat_kronis) AS obat_kronis,
                        SUM(a.obat_kemo) AS obat_kemo
                    FROM {$source}
                    WHERE a.kode_rs = ?
                    AND a.discharge_date >= ?
                    AND a.discharge_date < ?
                    GROUP BY
                        MONTH(a.discharge_date),
                        a.ptd,
                        a.sl
                    ORDER BY NULL;
                ";

        $recordset = $this->db->query($query, [
            $koders, sprintf('%04d-01-01', $periode), sprintf('%04d-01-01', $periode + 1)
        ]);
        $rows = $recordset->getResult();
        usort($rows, static function ($a, $b) {
            return ((int)$a->periode <=> (int)$b->periode)
                ?: ((int)$a->ptd <=> (int)$b->ptd)
                ?: strcmp((string)$a->sl, (string)$b->sl);
        });
        if ($cacheKey !== null) service('cache')->save($cacheKey, $rows, 120);
        return $rows;
    }
    
    public function codeRankings(string $hospital, int $year, array $scope, bool $refresh = false): array
    {
        $cacheKey = 'ur_dashboard_codes_v2_' . \Modules\Klaim\Services\ClaimAnalytics::cacheKey(
            $scope, $hospital, '', [], ['year' => (string) $year]
        );
        if (!$refresh) {
            $cached = service('cache')->get($cacheKey);
            if (is_array($cached)) return $cached;
        }
        // Group identical code profiles first; no patient identifiers leave the database.
        $source = $this->aggregateSource();
        $result = $this->db->query("SELECT MONTH(a.discharge_date) AS periode, a.ptd,
                a.diaglist, a.proclist, COUNT(*) AS jumlah_kasus
            FROM {$source}
            WHERE a.kode_rs = ? AND a.discharge_date >= ? AND a.discharge_date < ?
            GROUP BY MONTH(a.discharge_date), a.ptd, a.diaglist, a.proclist
            ORDER BY NULL", [$hospital, sprintf('%04d-01-01', $year), sprintf('%04d-01-01', $year + 1)]);
        $counts = [];
        while ($row = $result->getUnbufferedRow('array')) {
            foreach (['diagnosis' => 'diaglist', 'procedure' => 'proclist'] as $kind => $field) {
                $codes = array_unique(array_filter(array_map(static function ($code) {
                    return strtoupper(trim($code));
                }, explode(';', (string) $row[$field])), static function ($code) {
                    return $code !== '';
                }));
                foreach ($codes as $code) {
                    $key = $kind . '|' . $row['periode'] . '|' . $row['ptd'] . '|' . $code;
                    if (!isset($counts[$key])) {
                        $counts[$key] = ['kind' => $kind, 'periode' => (int) $row['periode'],
                            'ptd' => (string) $row['ptd'], 'code' => (string) $code, 'count' => 0];
                    }
                    $counts[$key]['count'] += (int) $row['jumlah_kasus'];
                }
            }
        }
        $result->freeResult();
        $rows = array_values($counts);
        $names = [];
        $codes = array_values(array_unique(array_column($rows, 'code')));
        // Resolve the shared ICD master in batches, never once per ranking row.
        foreach (array_chunk($codes, 500) as $batch) {
            $references = $this->db->table('dt01_icd_code')
                ->select('ICD_CODE, CODE_TYPE, DESCRIPTION')
                ->whereIn('CODE_TYPE', ['DIAGNOSIS', 'PROCEDURE'])
                ->whereIn('ICD_CODE', $batch)->get()->getResultArray();
            foreach ($references as $reference) {
                $key = strtolower(trim($reference['CODE_TYPE'])) . '|' . strtoupper(trim($reference['ICD_CODE']));
                $description = trim((string) $reference['DESCRIPTION']);
                if ($description === '') continue;
                // Conflicting editions must not produce an arbitrary display name.
                if (array_key_exists($key, $names) && $names[$key] !== $description) {
                    $names[$key] = null;
                } elseif (!array_key_exists($key, $names)) {
                    $names[$key] = $description;
                }
            }
        }
        foreach ($rows as &$row) {
            $row['name'] = $names[$row['kind'] . '|' . $row['code']] ?? null;
        }
        unset($row);
        service('cache')->save($cacheKey, $rows, 120);
        return $rows;
    }

    private function aggregateSource(): string
    {
        if ($this->db->DBDriver === 'MySQLi') {
            foreach ($this->db->getIndexData('dt01_bpjs_ur_dt') as $index) {
                if ($index->name === 'idx_ur_rs_discharge'
                    && array_map('strtolower', $index->fields) === ['kode_rs', 'discharge_date']) {
                    return 'dt01_bpjs_ur_dt a FORCE INDEX (idx_ur_rs_discharge)';
                }
            }
        }
        return 'dt01_bpjs_ur_dt a';
    }
}
