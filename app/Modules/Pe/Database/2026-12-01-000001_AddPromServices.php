<?php
namespace Modules\Pe\Database;

use CodeIgniter\Database\Migration;

class AddPromServices extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('prom_services', 'dt01_pe_instrument_ms')) {
            $this->forge->addColumn('dt01_pe_instrument_ms', [
                'prom_services' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('dt01_pe_instrument_ms', 'prom_services');
    }
}
