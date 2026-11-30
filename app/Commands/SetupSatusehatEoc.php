<?php
namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SetupSatusehatEoc extends BaseCommand
{
    protected $group = 'SATUSEHAT';
    protected $name = 'satusehat:setup-eoc';
    protected $description = 'Menyiapkan tabel lokal EpisodeOfCare tanpa menghapus data.';

    public function run(array $params)
    {
        (new \Modules\Satusehat\Database\CreateEpisodeMaster(\Config\Database::forge()))->up();
        CLI::write('Tabel lokal EOC tersedia.', 'green');
    }
}
