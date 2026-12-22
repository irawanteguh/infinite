<?php

namespace Modules\Pe\Database;

use CodeIgniter\Database\Migration;
use Modules\Pe\Config\PremFeedback;

class AddPremFeedback extends Migration
{
    private const TABLE = 'dt01_pe_prem_response_hd';

    public function up()
    {
        $this->db->resetDataCache();
        $columns = [];
        foreach (PremFeedback::FIELDS as $field => $label) {
            if (!$this->db->fieldExists($field, self::TABLE)) {
                $columns[$field] = ['type' => 'TEXT', 'null' => true];
            }
        }
        if ($columns && !$this->forge->addColumn(self::TABLE, $columns)) {
            throw new \RuntimeException('Kolom masukan PREM tidak dapat ditambahkan.');
        }
        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->forge->dropColumn(self::TABLE, array_keys(PremFeedback::FIELDS));
        $this->db->resetDataCache();
    }
}
