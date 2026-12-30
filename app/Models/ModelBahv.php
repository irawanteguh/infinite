<?php

namespace App\Models;

use CodeIgniter\Model;

class ModelBahv extends Model{
    protected $DBGroup = null;
    private $reviewStorageAvailable;

    function insertpendingbahv($data){
        $table=\Modules\Ur\Models\ReviewFindingModel::CHECKS;
        if ($this->reviewStorageAvailable === null) $this->reviewStorageAvailable=$this->db->tableExists($table);
        $this->db->transBegin();
        try {
            if (!$this->db->table('dt01_bpjs_pending_klaim')->insert($data)) throw new \RuntimeException('Impor BAHV gagal.');
            if ($this->reviewStorageAvailable && !$this->db->table($table)->where('provider',$data['KODEPPK'])->where('sep',$data['NOSEP'])->update(['is_current'=>0])) throw new \RuntimeException('Invalidasi review BAHV gagal.');
            if (!$this->db->transStatus() || !$this->db->transCommit()) throw new \RuntimeException('Transaksi BAHV gagal.');
            return true;
        } catch (\Throwable $e) {
            if (!$this->db->transStatus()) {
                // CI 4.4 keeps a failed transaction flag after a manual rollback.
                // Complete this failed group in non-strict mode so later import rows can proceed.
                $strict=$this->db->transStrict;
                $this->db->transStrict(false);
                try { $this->db->transComplete(); } finally { $this->db->transStrict($strict); }
            } else $this->db->transRollback();
            throw $e;
        }
    }
    
}