<?php

namespace Modules\Ur\Database;

use CodeIgniter\Database\Migration;
use Modules\Ur\Services\TariffComparison;

class AddTariffComparison extends Migration
{
    public function up()
    {
        $table = 'dt01_bpjs_ur_dt';
        $this->db->resetDataCache();
        $existing = array_map('strtolower', $this->db->getFieldNames($table));
        $columns = [];
        foreach (TariffComparison::COLUMNS as $column) {
            if (in_array($column, $existing, true)) continue;
            $columns[$column] = strpos($column, 'selisih_') === 0
                ? ['type' => 'DECIMAL', 'constraint' => '19,2', 'null' => true, 'default' => null]
                : ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'default' => null];
        }
        if ($columns && !$this->forge->addColumn($table, $columns)) {
            throw new \RuntimeException('Kolom perbandingan tarif belum dapat disiapkan.');
        }
        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->db->resetDataCache();
        $existing = array_map('strtolower', $this->db->getFieldNames('dt01_bpjs_ur_dt'));
        $columns = array_intersect(TariffComparison::COLUMNS, $existing);
        if ($columns) $this->forge->dropColumn('dt01_bpjs_ur_dt', $columns);
        $this->db->resetDataCache();
    }
}
