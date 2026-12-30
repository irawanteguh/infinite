<?php
namespace Modules\Ur\Database;

use CodeIgniter\Database\Migration;

class CreateReviewFindings extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'check_id' => ['type'=>'VARCHAR','constraint'=>64],
            'kode_rs' => ['type'=>'VARCHAR','constraint'=>20],
            'provider' => ['type'=>'VARCHAR','constraint'=>20],
            'sep' => ['type'=>'VARCHAR','constraint'=>100],
            'period_year' => ['type'=>'SMALLINT'],
            'discharge_date' => ['type'=>'DATETIME','null'=>true],
            'service' => ['type'=>'VARCHAR','constraint'=>2],
            'input_hash' => ['type'=>'VARCHAR','constraint'=>64],
            'rule_version' => ['type'=>'VARCHAR','constraint'=>64],
            'checked_at' => ['type'=>'DATETIME'],
            'is_current' => ['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'episode_json' => ['type'=>'LONGTEXT'],
        ]);
        $this->forge->addKey('check_id', true);
        $this->forge->addKey(['kode_rs','provider','period_year','is_current','sep']);
        $this->forge->addKey(['kode_rs','sep']);
        $this->forge->addKey(['provider','sep']);
        $this->forge->createTable('dt01_bpjs_ur_review_checks', true);
        $this->forge->addField([
            'finding_id' => ['type'=>'VARCHAR','constraint'=>64],
            'check_id' => ['type'=>'VARCHAR','constraint'=>64],
            'category' => ['type'=>'VARCHAR','constraint'=>20],
            'rule_code' => ['type'=>'VARCHAR','constraint'=>100],
            'title' => ['type'=>'TEXT'],
            'note' => ['type'=>'TEXT'],
            'entry_status' => ['type'=>'VARCHAR','constraint'=>40,'null'=>true],
            'review_status' => ['type'=>'VARCHAR','constraint'=>24,'default'=>'belum_ditinjau'],
            'reviewed_by' => ['type'=>'VARCHAR','constraint'=>100,'null'=>true],
            'reviewed_at' => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('finding_id', true);
        $this->forge->addKey(['check_id','rule_code'], false, true);
        $this->forge->addKey(['category','check_id']);
        $this->forge->addForeignKey('check_id','dt01_bpjs_ur_review_checks','check_id','CASCADE','CASCADE');
        $this->forge->createTable('dt01_bpjs_ur_review_findings', true);
        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->forge->dropTable('dt01_bpjs_ur_review_findings', true);
        $this->forge->dropTable('dt01_bpjs_ur_review_checks', true);
        $this->db->resetDataCache();
    }
}
