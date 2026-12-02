<?php

namespace Modules\Pe\Database;

use CodeIgniter\Database\Migration;

class AddSkmRespondentPhone extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('respondent_phone', 'dt01_pe_skm_response_hd')) {
            $this->forge->addColumn('dt01_pe_skm_response_hd', [
                'respondent_phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('dt01_pe_skm_response_hd', 'respondent_phone');
    }
}
