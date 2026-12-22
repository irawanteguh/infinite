<?php
namespace Modules\Klaim\Services;

use App\Libraries\ModuleAccess;

/** Group authorized links inside the analytics workspace only. */
final class ClaimWorkspace
{
    public const GROUPS = [
        'Ringkasan dan data' => ['ur/dashboard', 'ur/dataeklaim'],
        'Utilisasi dan kompleksitas' => ['ur/los', 'ur/severity1', 'ur/severity3', 'ur/casemixindex', 'ur/analystsl'],
        'Tarif dan komponen' => ['ur/biaya', 'ur/tarifpositif', 'ur/tarifnegatif', 'ur/topup'],
        'Klinis dan audit' => ['ur/diagnosa', 'ur/auditkoding', 'ur/auditmedik', 'ur/dm', 'ur/icu',
            'ur/malnutrisi', 'ur/pneumonia', 'ur/tumor', 'ur/ventilator'],
        'Verifikasi klaim' => ['klaim/pending', 'klaim/berulang', 'klaim/slitlamp'],
    ];

    public static function route(array $row): string
    {
        return strtolower(($row['package'] ?? '') . '/' . ($row['def_controller'] ?? ''));
    }

    public static function reports(array $navigation): array
    {
        $known = array_flip(array_merge(...array_values(self::GROUPS)));
        $reports = [];
        foreach ($navigation as $row) {
            $route = self::route($row);
            if (isset($known[$route]) && ModuleAccess::hasRoute($row) && (string) ($row['active'] ?? '1') === '1') {
                $reports[$route] = $row['modules_name'] ?? $route;
            }
        }
        return $reports;
    }
}
