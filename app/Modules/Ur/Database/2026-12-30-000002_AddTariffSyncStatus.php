<?php
namespace Modules\Ur\Database;

use CodeIgniter\Database\Migration;

class AddTariffSyncStatus extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();
        $fields = array_map('strtolower', $this->db->getFieldNames('dt01_bpjs_ur_dt'));
        // Do not recreate the legacy column after the universal status rename.
        if (in_array('synced', $fields, true)) return;
        if (!in_array('tariff_synced', $fields, true)) {
            if (!$this->forge->addColumn('dt01_bpjs_ur_dt', [
                'tariff_synced' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false],
            ])) throw new \RuntimeException('Penanda Sync belum dapat disiapkan.');
        }
        $this->db->resetDataCache();
        // Existing persisted results are evidence of a previous calculation.
        // Rows without any result remain unmarked until explicitly processed.
        if (!$this->db->table('dt01_bpjs_ur_dt')->where('tariff_synced', 0)
            ->groupStart()->where('selisih_inacbg IS NOT NULL', null, false)
            ->orWhere('flag_inacbg IS NOT NULL', null, false)
            ->orWhere('selisih_idrg IS NOT NULL', null, false)
            ->orWhere('flag_idrg IS NOT NULL', null, false)->groupEnd()
            ->update(['tariff_synced' => 1])) throw new \RuntimeException('Status Sync lama belum dapat ditandai.');
    }

    public function down()
    {
        $this->db->resetDataCache();
        if (in_array('tariff_synced', array_map('strtolower', $this->db->getFieldNames('dt01_bpjs_ur_dt')), true)) {
            $this->forge->dropColumn('dt01_bpjs_ur_dt', 'tariff_synced');
        }
        $this->db->resetDataCache();
    }
}
