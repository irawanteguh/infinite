<?php
namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class RenameUrSynced extends BaseCommand
{
    protected $group = 'UR';
    protected $name = 'ur:rename-synced';
    protected $description = 'Mengganti tariff_synced menjadi synced tanpa mengubah nilai status.';

    public function run(array $params)
    {
        require_once APPPATH . 'Modules/Ur/Database/2026-12-30-000004_RenameSynced.php';
        try {
            (new \Modules\Ur\Database\RenameSynced())->up();
            CLI::write('Kolom synced siap.', 'green');
            return EXIT_SUCCESS;
        } catch (\Throwable $e) {
            CLI::error('Rename belum berhasil. Periksa skema dan dukungan online DDL.');
            return EXIT_ERROR;
        }
    }
}
