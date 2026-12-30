<?php
namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SetupUrTariffSyncStatus extends BaseCommand
{
    protected $group = 'UR';
    protected $name = 'ur:setup-tariff-sync-status';
    protected $description = 'Menyiapkan penanda status Sync dan mengenali hasil perbandingan yang sudah tersimpan.';

    public function run(array $params)
    {
        require_once APPPATH . 'Modules/Ur/Database/2026-12-30-000002_AddTariffSyncStatus.php';
        try {
            (new \Modules\Ur\Database\AddTariffSyncStatus())->up();
            CLI::write('Penanda status Sync siap.', 'green');
            return EXIT_SUCCESS;
        } catch (\Throwable $e) {
            log_message('error', 'Persiapan status Sync gagal ({type}).', ['type' => get_class($e)]);
            CLI::error('Penanda status Sync belum siap. Periksa koneksi, skema, dan izin perubahan tabel.');
            return EXIT_ERROR;
        }
    }
}
