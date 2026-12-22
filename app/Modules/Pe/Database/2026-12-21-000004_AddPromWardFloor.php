<?php

namespace Modules\Pe\Database;

use CodeIgniter\Database\Migration;

class AddPromWardFloor extends Migration
{
    private const TABLE = 'dt01_pe_prom_response_hd';

    public function up()
    {
        $this->db->resetDataCache();
        if (!$this->db->fieldExists('ward_floor', self::TABLE)
            && !$this->forge->addColumn(self::TABLE, ['ward_floor' => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true]])) {
            throw new \RuntimeException('Kolom lantai PROM tidak dapat ditambahkan.');
        }
        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->forge->dropColumn(self::TABLE, 'ward_floor');
        $this->db->resetDataCache();
    }
}
