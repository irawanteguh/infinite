<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Ur\Database\AddTariffComparison;

class SetupUrTariffComparison extends BaseCommand
{
    protected $group = 'UR';
    protected $name = 'ur:setup-tariff-comparison';
    protected $description = 'Menyiapkan empat kolom hasil perbandingan tarif E-Klaim tanpa mengubah tarif sumber.';

    public function run(array $params)
    {
        require_once APPPATH . 'Modules/Ur/Database/2026-12-30-000001_AddTariffComparison.php';
        try {
            (new AddTariffComparison())->up();
            CLI::write('Kolom perbandingan tarif siap. Gunakan Sync di Data E-Klaim sesuai periode dan layanan.', 'green');
            return EXIT_SUCCESS;
        } catch (\Throwable $e) {
            log_message('error', 'Persiapan perbandingan tarif gagal ({type}, kode {code}).', [
                'type' => get_class($e), 'code' => $e->getCode(),
            ]);
            CLI::error('Kolom belum dapat disiapkan. Periksa koneksi, skema, dan izin perubahan tabel.');
            return EXIT_ERROR;
        }
    }
}
