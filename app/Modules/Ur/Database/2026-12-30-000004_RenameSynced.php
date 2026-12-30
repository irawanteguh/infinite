<?php
namespace Modules\Ur\Database;

use CodeIgniter\Database\Migration;

class RenameSynced extends Migration
{
    public function up()
    {
        $this->rename('tariff_synced', 'synced');
    }

    public function down()
    {
        $this->rename('synced', 'tariff_synced');
    }

    private function rename(string $from, string $to): void
    {
        $this->db->resetDataCache();
        $fields = array_map('strtolower', $this->db->getFieldNames('dt01_bpjs_ur_dt'));
        if (in_array($to, $fields, true)) {
            if (in_array($from, $fields, true)) throw new \RuntimeException('Kedua kolom status tersedia; rename dibatalkan.');
            return;
        }
        if (!in_array($from, $fields, true)) throw new \RuntimeException('Kolom status sumber tidak tersedia.');
        $sql = $this->db->DBDriver === 'SQLite3'
            ? "ALTER TABLE dt01_bpjs_ur_dt RENAME COLUMN $from TO $to"
            : "ALTER TABLE dt01_bpjs_ur_dt CHANGE COLUMN $from $to TINYINT(1) NOT NULL DEFAULT 0, ALGORITHM=INPLACE, LOCK=NONE";
        if (!$this->db->query($sql)) throw new \RuntimeException('Rename status gagal.');
        $this->db->resetDataCache();
    }
}
