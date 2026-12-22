<?php
namespace Modules\Klaim\Services;

use InvalidArgumentException;

/** Dataset capabilities and the request contract shared by the presets and Explorer. */
final class ClaimAnalytics
{
    public const COMPONENTS = [
        'prosedur_non_bedah', 'prosedur_bedah', 'konsultasi', 'tenaga_ahli', 'keperawatan',
        'penunjang', 'radiologi', 'laboratorium', 'pelayanan_darah', 'rehabilitasi',
        'kamar_akomodasi', 'rawat_intensif', 'obat', 'alkes', 'bmhp', 'sewa_alat', 'obat_kronis', 'obat_kemo',
    ];
    public const LIMIT = 50;
    public const CACHE_TTL = 120;
    private const REVISION_KEY = 'claim_analytics_revision';

    public static function cacheKey(array $scope, string $hospital, string $provider, array $catalog, array $q): string
    {
        unset($q['refresh']);
        ksort($q);
        $revision = service('cache')->get(self::REVISION_KEY);
        return 'claim_summary_v2_' . hash('sha256', serialize([$scope, $hospital, $provider, $catalog, $revision, $q]));
    }

    /** Expire both standalone and linked results after a successful import batch. */
    public static function invalidate(): void
    {
        try {
            // Outlive any pre-import request that is still computing a result.
            service('cache')->save(self::REVISION_KEY, bin2hex(random_bytes(12)), self::CACHE_TTL + 120);
        } catch (\Throwable $e) {
            log_message('warning', 'Pembaruan cache analitik klaim gagal. Hasil tersimpan mengikuti TTL.');
        }
    }


    public static function catalog(array $reports, string $hospital, string $provider): array
    {
        $data = [];
        $detail = isset($reports['ur/dataeklaim']);
        $dashboard = isset($reports['ur/dashboard']);
        $common = ['month'=>'Bulan', 'service'=>'Layanan', 'severity'=>'Severity'];
        $clinical = ['physician'=>'DPJP', 'diagnosis'=>'Diagnosis pertama', 'procedure'=>'Prosedur pertama',
            'cbg'=>'INA-CBG', 'stay'=>'Durasi rawat inap'];
        $count = ['count'=>['Jumlah', ['count']]];
        $sep = ['uniqueSep'=>['SEP unik terisi', ['distinct']]];
        $nominal = ['sum','avg'];
        if ($hospital !== '' && ($dashboard || $detail)) {
            $data['episode'] = [
                'name'=>'Episode e-Klaim', 'dimensions'=>$common + ($detail ? $clinical : []),
                'metrics'=>$count + [
                    'hospital'=>['Tarif RS', $nominal], 'ina'=>['Total INA-CBG', $nominal],
                    'idrg'=>['Tarif iDRG', $nominal], 'gap'=>['Selisih INA-CBG − RS', ['sum']],
                    'los'=>['LOS rawat inap', ['avg']], 'negative'=>['Episode selisih negatif', ['count']],
                ] + ($detail ? $sep : []), 'components'=>$dashboard,
            ];
        }
        if ($provider !== '' && isset($reports['klaim/pending'])) {
            $data['claim'] = [
                'name'=>'Snapshot BAHV', 'dimensions'=>$common + ['status'=>'Status', 'algorithm'=>'Kategori algoritma', 'cbg'=>'INA-CBG'],
                'metrics'=>$count + $sep + [
                    'submission'=>['Pengajuan', $nominal], 'pending'=>['Baris pending', ['count']],
                    'amount'=>['Pengajuan pending', $nominal], 'rejected'=>['Tidak layak', ['count']],
                    'dispute'=>['Dispute eksplisit', ['count']],
                ],
            ];
        }
        if ($detail && isset($data['episode'], $data['claim'])) {
            $data['linked'] = [
                'name'=>'Episode dengan kunci unik', 'dimensions'=>$common + $clinical + ['outcome'=>'Jejak BAHV', 'category'=>'Kategori BAHV per kunci'],
                'metrics'=>$count + [
                    'matched'=>['Ada BAHV', ['count']], 'pending'=>['Ada pending', ['count']],
                    'rate'=>['Proporsi dengan pending', ['ratio']], 'amount'=>['Pengajuan pending terkait', ['sum']],
                    'dispute'=>['Ada dispute eksplisit', ['count']],
                ],
            ];
        }
        return $data;
    }

    public static function validate(array $input, array $catalog): array
    {
        $defaults = ['source'=>'', 'refresh'=>'0', 'mode'=>'explore', 'year'=>'', 'month'=>'', 'service'=>'', 'status'=>'',
            'dimension'=>'service', 'split'=>'', 'metric'=>'count', 'aggregation'=>'count', 'sort'=>'high',
            'offset'=>'0', 'filter'=>'', 'value'=>'', 'second'=>'', 'other'=>''];
        if (array_diff_key($input, $defaults)) throw new InvalidArgumentException('Parameter tidak dikenal.');
        $q = $input + $defaults;
        foreach ($q as $value) {
            if (!is_string($value) || mb_strlen($value) > 200 || !mb_check_encoding($value, 'UTF-8')
                || preg_match('/[\x00-\x1F\x7F]/', $value)) throw new InvalidArgumentException('Format filter tidak valid.');
        }
        if (!isset($catalog[$q['source']])) throw new \DomainException('Akses atau kode organisasi tidak tersedia.');
        $source = $catalog[$q['source']];
        $dims = $source['dimensions'];
        if (!preg_match('/^\d{4}$/D', $q['year']) || (int)$q['year'] < 2014 || (int)$q['year'] > (int)date('Y')
            || !preg_match('/^(?:[1-9]|1[012])?$/D', $q['month']) || !in_array($q['service'], ['', '1','2'], true)
            || !in_array($q['status'], $q['source'] === 'claim' ? ['', 'PENDING','TIDAK LAYAK','DISPUTE'] : [''], true)) {
            throw new InvalidArgumentException('Periode, layanan, atau status tidak valid.');
        }
        if (!in_array($q['refresh'], ['0','1'], true)
            || !in_array($q['mode'], ['explore','summary','components'], true)
            || ($q['mode'] === 'components' && empty($source['components']))
            || !isset($dims[$q['dimension']]) || ($q['split'] !== '' && !isset($dims[$q['split']]))
            || $q['dimension'] === $q['split'] || !in_array($q['sort'], ['high','low','label'], true)
            || !in_array($q['aggregation'], $source['metrics'][$q['metric']][1] ?? [], true)
            || !preg_match('/^\d{1,4}$/D', $q['offset']) || (int)$q['offset'] > 1000 || (int)$q['offset'] % self::LIMIT) {
            throw new InvalidArgumentException('Kombinasi analisis tidak tersedia.');
        }
        foreach (['filter'=>'value','second'=>'other'] as $key => $value) {
            if (($q[$key] === '') !== ($q[$value] === '') || ($q[$key] !== '' && !isset($dims[$q[$key]]))) {
                throw new InvalidArgumentException('Filter kelompok tidak valid.');
            }
        }
        if ($q['second'] !== '' && ($q['filter'] === '' || $q['second'] === $q['filter'])) {
            throw new InvalidArgumentException('Gunakan dua dimensi berbeda.');
        }
        return $q;
    }
}
