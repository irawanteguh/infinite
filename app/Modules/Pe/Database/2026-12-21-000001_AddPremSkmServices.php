<?php

namespace Modules\Pe\Database;

use CodeIgniter\Database\Migration;
use Modules\Pe\Config\GeneralQuestionnaires;

class AddPremSkmServices extends Migration
{
    private const TABLE = 'dt01_pe_instrument_ms';

    public function up()
    {
        $this->db->resetDataCache();
        foreach (GeneralQuestionnaires::PREM_LINKS as $field) {
            if (!$this->db->fieldExists($field, self::TABLE)
                && !$this->forge->addColumn(self::TABLE, [$field => ['type' => 'CHAR', 'constraint' => 1, 'null' => true]])) {
                throw new \RuntimeException('Gagal menambahkan kolom tautan SKM.');
            }
        }

        $indexes = $this->db->getIndexData(self::TABLE);
        foreach (GeneralQuestionnaires::PREM_LINKS as $field) {
            if (isset($indexes[$field])) {
                continue;
            }
            if (!$this->db->table(self::TABLE)->where('code', 'PREM_RS')->where('type', 'PREM')->update([$field => '1'])
                || !$this->db->query("ALTER TABLE dt01_pe_instrument_ms ADD UNIQUE KEY {$field} (group_id, org_id, {$field})")) {
                throw new \RuntimeException('Gagal menyiapkan tautan awal PREM dan SKM.');
            }
        }
        $this->db->resetDataCache();
    }

    public function down()
    {
        foreach (GeneralQuestionnaires::PREM_LINKS as $field) {
            $this->db->query("ALTER TABLE dt01_pe_instrument_ms DROP INDEX {$field}, DROP COLUMN {$field}");
        }
        $this->db->resetDataCache();
    }
}
