<?php

namespace App\Models;

use CodeIgniter\Model;
use Modules\Ur\Services\TariffComparison;

class Modelur extends Model{
    protected $DBGroup = null;
    private $comparisonAvailable;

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

    function insertstatusur($data){
        return $this->writeBuilder($data)->insert();
    }

    function updatestatusur($nomorsep, $data){
        return $this->writeBuilder($data)->where('sep', $nomorsep)->where('kode_rs', $data['KODE_RS'])->update();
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
            if ($statusColumn = TariffComparison::statusColumn($this->db)) {
                $builder->set($statusColumn, 1);
            }
            foreach (TariffComparison::expressions(...$values) as $column => $expression) {
                $builder->set($column, $expression, false);
            }
        }
        return $builder;
    }
    
}
