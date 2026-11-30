<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;
use Modules\Qi\Database\CreateDailyAssessment;

class SetupQiAssessment extends BaseCommand
{
    protected $group = 'QI';
    protected $name = 'qi:setup-assessment';
    protected $description = 'Menambahkan penyimpanan penilaian indikator per tanggal.';

    public function run(array $params)
    {
        $db = Database::connect();
        (new CreateDailyAssessment(Database::forge($db)))->up();
        (new \Modules\Qi\Database\AddAssessmentSubmissionTime(Database::forge($db)))->up();
        CLI::write('Penyimpanan penilaian harian tersedia.', 'green');
    }
}
