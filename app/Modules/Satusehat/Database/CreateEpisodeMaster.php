<?php
namespace Modules\Satusehat\Database;

use CodeIgniter\Database\Migration;

class CreateEpisodeMaster extends Migration
{
    public const TABLE = 'dt01_satusehat_eoc_ms';

    public function up()
    {
        $this->forge->addField([
            'eoc_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'group_id' => ['type' => 'VARCHAR', 'constraint' => 64],
            'org_id' => ['type' => 'VARCHAR', 'constraint' => 64],
            'target_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'environment_id' => ['type' => 'VARCHAR', 'constraint' => 64],
            'satusehat_id' => ['type' => 'VARCHAR', 'constraint' => 64],
            'patient_ihs' => ['type' => 'VARCHAR', 'constraint' => 64],
            'status' => ['type' => 'VARCHAR', 'constraint' => 32],
            'resource_json' => ['type' => 'LONGTEXT'],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('eoc_id', true);
        $this->forge->addUniqueKey(['group_id', 'org_id', 'target_hash', 'satusehat_id'], 'eoc_scope');
        $attributes = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
        if (!$this->forge->createTable(self::TABLE, true, $attributes)) throw new \RuntimeException('Tabel EOC belum tersedia.');
    }

    public function down()
    {
        $this->forge->dropTable(self::TABLE, true);
    }
}
