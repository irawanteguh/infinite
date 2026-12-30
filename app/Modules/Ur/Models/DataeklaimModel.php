<?php

namespace Modules\Ur\Models;

use CodeIgniter\Model;
use Modules\Ur\Services\TariffComparison;

class DataeklaimModel extends Model
{
    protected $DBGroup = null;

    public function periode()
    {
        return array_map(static fn($year) => (object) ['periode' => $year], range((int) date('Y'), 2014));
    }

    protected function scoped($koders, int $year, string $service = '', int $month = 0)
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month ?: 1);
        $endDate = $month ? date('Y-m-d', strtotime($startDate . ' +1 month')) : sprintf('%04d-01-01', $year + 1);
        $builder = $this->db->table('dt01_bpjs_ur_dt AS a')
            ->where('a.kode_rs', $koders)
            ->where('a.discharge_date >=', $startDate)
            ->where('a.discharge_date <', $endDate);
        if ($service !== '') $builder->where('a.ptd', $service);
        return $builder;
    }

    public function page($koders, int $year, int $start, int $length, string $term, bool $refreshSummary = false, string $service = '', int $month = 0, string $flagInacbg = '', string $flagIdrg = '')
    {
        foreach ([$flagInacbg, $flagIdrg] as $flag) {
            if (!in_array($flag, ['', 'Sama', 'Lebih tinggi', 'Lebih rendah'], true)) throw new \InvalidArgumentException('Filter flag tidak valid.');
        }
        $scope = $this->scoped($koders, $year, $service, $month);
        if ($flagInacbg !== '') $scope->where('a.flag_inacbg', $flagInacbg);
        if ($flagIdrg !== '') $scope->where('a.flag_idrg', $flagIdrg);
        $cache = service('cache');
        $key = 'eklaim_summary_' . hash('sha256', $koders . ':' . $year . ':' . $service . ':' . $month . ':' . $flagInacbg . ':' . $flagIdrg);
        $summary = $refreshSummary ? null : $cache->get($key);
        if (!is_array($summary)) {
            $summary = (clone $scope)
                ->select('COUNT(*) AS episodes, COALESCE(SUM(a.tarif_rs), 0) AS tarif_rs, COALESCE(SUM(a.total_tarif), 0) AS total_tarif, COALESCE(SUM(a.idrg_total_tarif), 0) AS idrg_total_tarif', false)
                ->get()->getRowArray();
            $cache->save($key, $summary, 30);
        }
        $builder = clone $scope;
        if ($term !== '') {
            $builder->groupStart();
            foreach (['sep', 'nokartu', 'mrn', 'nama_pasien', 'dpjp', 'diaglist', 'proclist'] as $index => $column) {
                if ($index === 0) $builder->like('a.' . $column, $term);
                else $builder->orLike('a.' . $column, $term);
            }
            $builder->orLike("DATE_FORMAT(a.admission_date, '%d.%m.%Y')", $term)
                ->orLike("DATE_FORMAT(a.discharge_date, '%d.%m.%Y')", $term)->groupEnd();
        }
        $filtered = $term === '' ? (int) $summary['episodes'] : (clone $builder)->countAllResults();
        $builder->select('a.selisih_inacbg, a.flag_inacbg, a.selisih_idrg, a.flag_idrg');
        $rows = $builder->select('a.sep, a.nokartu, a.mrn, a.los, a.nama_pasien, a.ptd, a.dpjp, a.diaglist, a.proclist, a.tarif_rs, a.total_tarif, a.idrg_total_tarif')
            ->select("DATE_FORMAT(a.admission_date, '%d.%m.%Y') AS admission_date, DATE_FORMAT(a.discharge_date, '%d.%m.%Y') AS discharge_date", false)
            ->orderBy('a.discharge_date', 'DESC')->orderBy('a.sep', 'ASC')->orderBy('a.mrn', 'ASC')
            ->limit($length, $start)->get()->getResultArray();
        return ['recordsTotal' => (int) $summary['episodes'], 'recordsFiltered' => $filtered, 'data' => $rows, 'summary' => $summary];
    }

    private function syncSelection(string $koders, string $selection)
    {
        if ($koders === '' || !in_array($selection, ['unsynced', 'synced', 'all'], true)) {
            throw new \InvalidArgumentException('Pilihan cakupan Automated Flag tidak valid.');
        }
        $statusColumn = TariffComparison::statusColumn($this->db);
        if (!TariffComparison::available($this->db) || $statusColumn === null) {
            throw new \DomainException('Penanda status Automated Flag belum tersedia. Administrator perlu menjalankan migrasi status.');
        }
        $builder = $this->db->table('dt01_bpjs_ur_dt AS a')->where('a.kode_rs', $koders);
        if ($selection === 'synced') $builder->where('a.' . $statusColumn, 1);
        if ($selection === 'unsynced') $builder->where('a.' . $statusColumn, 0);
        return $builder;
    }

    public function tariffSyncPlan(string $koders, string $selection): array
    {
        // Group on the indexed timestamp; combine calendar days after aggregation.
        $rows = $this->syncSelection($koders, $selection)
            ->select('a.discharge_date AS discharged_at, COUNT(*) AS total', false)
            ->groupBy('a.discharge_date')->orderBy('a.discharge_date')->get()->getResultArray();
        $days = [];
        foreach ($rows as $row) {
            $day = $row['discharged_at'] === null ? 'undated' : substr($row['discharged_at'], 0, 10);
            $days[$day] = ($days[$day] ?? 0) + (int) $row['total'];
        }
        $plan = [];
        foreach ($days as $day => $total) $plan[] = ['day' => $day, 'total' => $total];
        return $plan;
    }

    public function syncSelectedTariffs(string $koders, string $selection, string $day): int
    {
        if ($day !== 'undated' && !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $day)) {
            throw new \InvalidArgumentException('Tanggal batch tidak valid.');
        }
        $builder = $this->syncSelection($koders, $selection);
        // Include missing dates too; all periods means every row of this hospital.
        if ($day === 'undated') {
            $builder->where('a.discharge_date', null);
        } elseif (checkdate((int) substr($day, 5, 2), (int) substr($day, 8, 2), (int) substr($day, 0, 4))) {
            $builder->where('a.discharge_date >=', $day . ' 00:00:00');
            if ($day === '9999-12-31') $builder->where('a.discharge_date <=', $day . ' 23:59:59.999999');
            else $builder->where('a.discharge_date <', date('Y-m-d', strtotime($day . ' +1 day')) . ' 00:00:00');
        } else {
            // Preserve legacy zero/partial dates without treating them as another day.
            $builder->where('DATE(a.discharge_date)', $day);
        }
        $expressions = TariffComparison::expressions('a.tarif_rs', 'a.total_tarif', 'a.idrg_total_tarif');
        $statusColumn = TariffComparison::statusColumn($this->db);
        $changed = ['COALESCE(a.' . $statusColumn . ', 0) <> 1'];
        foreach ($expressions as $column => $expression) {
            $builder->set($column, $expression, false);
            $operator = $this->db->DBDriver === 'SQLite3' ? 'IS' : '<=>';
            $changed[] = "NOT (a.$column $operator ($expression))";
        }
        $builder->set($statusColumn, 1)->where('(' . implode(' OR ', $changed) . ')', null, false);
        if (!$builder->update()) throw new \RuntimeException('Automated Flag gagal.');
        return $this->db->affectedRows();
    }

    public function syncTariffComparison(string $koders, int $year, string $service = '', int $month = 0, string $day = ''): int
    {
        if ($koders === '' || $year < 2014 || $year > (int) date('Y')
            || !in_array($service, ['', '1', '2'], true) || $month < 0 || $month > 12) {
            throw new \InvalidArgumentException('Cakupan Automated Flag tidak valid.');
        }
        if (!TariffComparison::available($this->db)) {
            throw new \DomainException('Kolom penyimpanan selisih dan flag belum tersedia. Administrator perlu menjalankan migrasi perbandingan tarif terlebih dahulu.');
        }
        $expressions = TariffComparison::expressions('a.tarif_rs', 'a.total_tarif', 'a.idrg_total_tarif');
        $builder = $this->scoped($koders, $year, $service, $month);
        if ($day !== '') {
            $builder->where('a.discharge_date >=', $day)->where('a.discharge_date <', date('Y-m-d', strtotime($day . ' +1 day')));
        }
        $changed = [];
        foreach ($expressions as $column => $expression) {
            $builder->set($column, $expression, false);
            $operator = $this->db->DBDriver === 'SQLite3' ? 'IS' : '<=>';
            $changed[] = "NOT (a.$column $operator ($expression))";
        }
        $builder->where('(' . implode(' OR ', $changed) . ')', null, false);
        // One statement updates all four derived fields atomically, without changing source tariffs.
        if (!$builder->update()) throw new \RuntimeException('Automated Flag gagal.');
        return $this->db->affectedRows();
    }
}
