<?php
namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SetupUrTariffSyncIndex extends BaseCommand
{
    protected $group = 'UR';
    protected $name = 'ur:setup-tariff-sync-index';
    protected $description = 'Menambahkan indeks gabungan RS, status Sync, dan tanggal pulang tanpa mengubah data klaim.';

    public function run(array $params)
    {
        require_once APPPATH . 'Modules/Ur/Database/2026-12-30-000003_AddTariffSyncIndex.php';
        try {
            (new \Modules\Ur\Database\AddTariffSyncIndex())->up();
            CLI::write('Indeks gabungan Sync siap.', 'green');
            return EXIT_SUCCESS;
        } catch (\Throwable $e) {
            log_message('error', 'Persiapan indeks Sync gagal ({type}).', ['type' => get_class($e)]);
            CLI::error('Indeks belum siap. Periksa koneksi dan dukungan online DDL; tidak ada fallback ke penguncian tabel.');
            return EXIT_ERROR;
        }
    }
}
