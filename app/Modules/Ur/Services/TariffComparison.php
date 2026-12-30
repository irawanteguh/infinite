<?php

namespace Modules\Ur\Services;

use CodeIgniter\Database\BaseConnection;

class TariffComparison
{
    public const COLUMNS = ['selisih_inacbg', 'flag_inacbg', 'selisih_idrg', 'flag_idrg'];

    public static function available(BaseConnection $db): bool
    {
        $fields = array_map('strtolower', $db->getFieldNames('dt01_bpjs_ur_dt'));
        return !array_diff(self::COLUMNS, $fields);
    }

    public static function statusColumn(BaseConnection $db): ?string
    {
        $fields = array_map('strtolower', $db->getFieldNames('dt01_bpjs_ur_dt'));
        if (in_array('synced', $fields, true)) return 'synced';
        return in_array('tariff_synced', $fields, true) ? 'tariff_synced' : null;
    }

    // Arguments are internal SQL expressions, never request parameters.
    public static function expressions(string $hospital, string $inacbg, string $idrg): array
    {
        $expressions = [];
        foreach (['inacbg' => $inacbg, 'idrg' => $idrg] as $name => $tariff) {
            $expressions['selisih_' . $name] = "($tariff - $hospital)";
            $expressions['flag_' . $name] = "CASE WHEN $tariff IS NULL OR $hospital IS NULL THEN NULL"
                . " WHEN $tariff = $hospital THEN 'Sama'"
                . " WHEN $tariff > $hospital THEN 'Lebih tinggi' ELSE 'Lebih rendah' END";
        }
        return $expressions;
    }
}
