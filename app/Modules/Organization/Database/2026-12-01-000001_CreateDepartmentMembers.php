<?php

namespace Modules\Organization\Database;

use CodeIgniter\Database\Migration;

class CreateDepartmentMembers extends Migration
{
    protected $DBGroup = 'tests';

    public function up()
    {
        $id = ['type' => 'VARCHAR', 'constraint' => 64];
        $this->forge->addField([
            'group_id' => $id,
            'org_id' => $id,
            'department_id' => $id,
            'user_id' => $id,
            'created_by' => $id,
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey(['group_id', 'org_id', 'department_id', 'user_id'], true);
        $attributes = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
        if (!$this->forge->createTable('dt01_gen_department_member', true, $attributes)) {
            throw new \RuntimeException('Tabel anggota tambahan gagal dibuat.');
        }
    }

    public function down()
    {
        $this->forge->dropTable('dt01_gen_department_member', true);
    }
}
