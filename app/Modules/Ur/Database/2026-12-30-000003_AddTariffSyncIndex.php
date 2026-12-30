<?php
namespace Modules\Ur\Database;

use CodeIgniter\Database\Migration;
use Modules\Ur\Services\TariffComparison;

class AddTariffSyncIndex extends Migration
{
    private const INDEX = 'idx_ur_rs_synced_discharge';

    public function up()
    {
        $this->db->resetDataCache();
        $statusColumn = TariffComparison::statusColumn($this->db);
        if ($statusColumn === null) throw new \RuntimeException('Kolom status belum tersedia.');
        $indexes = $this->db->getIndexData('dt01_bpjs_ur_dt');
        foreach ($indexes as $index) {
            if (array_map('strtolower', $index->fields) === ['kode_rs', $statusColumn, 'discharge_date']) return;
        }
        foreach ($indexes as $index) {
            if ($index->name === self::INDEX) throw new \RuntimeException('Nama indeks sudah dipakai dengan definisi berbeda.');
        }
        $sql = $this->db->DBDriver === 'SQLite3'
            ? 'CREATE INDEX ' . self::INDEX . ' ON dt01_bpjs_ur_dt (KODE_RS, ' . $statusColumn . ', DISCHARGE_DATE)'
            : 'ALTER TABLE dt01_bpjs_ur_dt ADD INDEX ' . self::INDEX . ' (KODE_RS, ' . $statusColumn . ', DISCHARGE_DATE), ALGORITHM=INPLACE, LOCK=NONE';
        if (!$this->db->query($sql)) throw new \RuntimeException('Indeks Sync belum dapat disiapkan.');
        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->db->resetDataCache();
        foreach ($this->db->getIndexData('dt01_bpjs_ur_dt') as $index) {
            if ($index->name !== self::INDEX) continue;
            $sql = $this->db->DBDriver === 'SQLite3' ? 'DROP INDEX ' . self::INDEX
                : 'ALTER TABLE dt01_bpjs_ur_dt DROP INDEX ' . self::INDEX . ', ALGORITHM=INPLACE, LOCK=NONE';
            if (!$this->db->query($sql)) throw new \RuntimeException('Indeks Sync belum dapat dihapus.');
        }
        $this->db->resetDataCache();
    }
}
