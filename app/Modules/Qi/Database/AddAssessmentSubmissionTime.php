<?php
namespace Modules\Qi\Database;

use CodeIgniter\Database\Migration;

class AddAssessmentSubmissionTime extends Migration
{
    public function up()
    {
        foreach (['dt01_qi_indikator_it', 'dt01_qi_penilaian_harian'] as $table) {
            if (!$this->db->fieldExists('first_submitted_at', $table)) {
                $this->forge->addColumn($table, [
                    'first_submitted_at' => ['type' => 'DATETIME', 'null' => true],
                ]);
            }
        }
        $this->db->resetDataCache();
    }

    public function down()
    {
        foreach (['dt01_qi_indikator_it', 'dt01_qi_penilaian_harian'] as $table) {
            $this->forge->dropColumn($table, 'first_submitted_at');
        }
    }
}
