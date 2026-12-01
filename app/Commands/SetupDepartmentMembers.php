<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Organization\Database\CreateDepartmentMembers;

class SetupDepartmentMembers extends BaseCommand
{
    protected $group = 'Organization';
    protected $name = 'department:setup-members';
    protected $description = 'Menyiapkan tabel anggota tambahan departemen pada koneksi tests.';

    public function run(array $params)
    {
        require_once APPPATH . 'Modules/Organization/Database/2026-12-01-000001_CreateDepartmentMembers.php';
        (new CreateDepartmentMembers())->up();

        CLI::write('Tabel anggota tambahan departemen pada koneksi tests siap.', 'green');
        return EXIT_SUCCESS;
    }
}
