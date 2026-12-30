<?php

namespace App\Models;

use CodeIgniter\Model;
use Modules\Ur\Services\TariffComparison;

class Modelur extends Model{
    protected $DBGroup = null;
    private $comparisonAvailable;
    private $reviewStorageAvailable;
    private $reviewModel;

    function cekdatastatusur($nomorsep, $koders){
        $query =
                "
                    select a.sep
                    from dt01_bpjs_ur_dt a
                    where a.sep = ?
                    and a.kode_rs = ?
                ";

        $recordset = $this->db->query($query, [$nomorsep, $koders]);
        return $recordset->getResult();
    }

    function insertstatusur($data, string $provider = ''){
        return $this->persistWithFlags($data, null, $provider);
    }

    function updatestatusur($nomorsep, $data, string $provider = ''){
        return $this->persistWithFlags($data, $nomorsep, $provider);
    }

    private function persistWithFlags(array $data, ?string $sep, string $provider): bool
    {
        $table=\Modules\Ur\Models\ReviewFindingModel::CHECKS;
        if ($this->reviewStorageAvailable === null) $this->reviewStorageAvailable=$this->db->tableExists($table);
        $this->db->transBegin();
        try {
            $builder=$this->writeBuilder($data);
            $saved=$sep === null ? $builder->insert() : $builder->where('sep',$sep)->where('kode_rs',$data['KODE_RS'])->update();
            if (!$saved) throw new \RuntimeException('Penyimpanan impor gagal.');
            if ($this->reviewStorageAvailable && !$this->db->table($table)->where('kode_rs',$data['KODE_RS'])->where('sep',$data['SEP'])->update(['is_current'=>0])) throw new \RuntimeException('Invalidasi hasil review gagal.');
            if ($this->reviewStorageAvailable) {
                if ($this->reviewModel===null) $this->reviewModel=new \Modules\Ur\Models\InternalReviewModel($this->db);
                $this->reviewModel->refreshImportedEpisode((string)$data['KODE_RS'],$provider,(string)$data['SEP'],$data['DISCHARGE_DATE'] ?? null);
            }
            if (!$this->db->transStatus() || !$this->db->transCommit()) throw new \RuntimeException('Transaksi impor gagal.');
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

    private function writeBuilder(array $data)
    {
        $builder = $this->db->table('dt01_bpjs_ur_dt')->set($data);
        if ($this->comparisonAvailable === null) $this->comparisonAvailable = TariffComparison::available($this->db);
        if ($this->comparisonAvailable) {
            $values = [];
            foreach (['TARIF_RS', 'TOTAL_TARIF', 'IDRG_TOTAL_TARIF'] as $column) {
                $values[] = 'CAST(' . $this->db->escape($data[$column] ?? null) . ' AS DECIMAL(18,2))';
            }
            if (TariffComparison::statusColumn($this->db) !== null) {
                $builder->set('synced', 1);
            }
            foreach (TariffComparison::expressions(...$values) as $column => $expression) {
                $builder->set($column, $expression, false);
            }
        }
        return $builder;
    }
    
}
