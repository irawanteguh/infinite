<?php

namespace Modules\Qi\Database;

use CodeIgniter\Database\Migration;

class CreateDailyAssessment extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'group_id' => ['type' => 'VARCHAR', 'constraint' => 36],
            'org_id' => ['type' => 'VARCHAR', 'constraint' => 36],
            'referensi_id' => ['type' => 'VARCHAR', 'constraint' => 36],
            'tanggal' => ['type' => 'DATE'],
            'numerator' => ['type' => 'DECIMAL', 'constraint' => '20,4'],
            'denumerator' => ['type' => 'DECIMAL', 'constraint' => '20,4'],
            'reason' => ['type' => 'TEXT', 'null' => true],
            'rtl' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'VARCHAR', 'constraint' => 36],
        ]);
        $this->forge->addKey(['group_id', 'org_id', 'referensi_id', 'tanggal'], true);
        $this->forge->createTable('dt01_qi_penilaian_harian', true);
    }

    public function down()
    {
        $this->forge->dropTable('dt01_qi_penilaian_harian', true);
    }
}
