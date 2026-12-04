<?php

namespace Modules\Qi\Models;

use CodeIgniter\Model;

class SummaryModel extends Model
{
    protected $DBGroup = null;
    private $summaryDepartment = null;

    public function userDepartments(string $group, string $org, string $user): array
    {
        $membership = $this->db->tableExists('dt01_gen_department_member')
            ? ' OR EXISTS (SELECT 1 FROM dt01_gen_department_member m WHERE m.group_id=d.group_id AND m.org_id=d.org_id AND m.department_id=d.department_id AND m.user_id=u.user_id)'
            : '';
        return $this->db->query(
            "SELECT DISTINCT d.department_id, d.department
             FROM dt01_gen_user_data u
             JOIN dt01_gen_department_ms d ON d.group_id=u.group_id AND d.org_id=u.org_id
             WHERE u.group_id=? AND u.org_id=? AND u.user_id=? AND u.active='1' AND d.active='1'
               AND (d.department_id=u.department_id OR d.user_id=u.user_id {$membership})
             ORDER BY d.department",
            [$group, $org, $user]
        )->getResultArray();
    }

    public function restrictToUserDepartment(string $group, string $org, string $user, ?string $department = null): string
    {
        $departments = array_column($this->userDepartments($group, $org, $user), 'department_id');
        $this->summaryDepartment = $department === null ? (string) ($departments[0] ?? '')
            : (in_array($department, $departments, true) ? $department : '');
        return $this->summaryDepartment;
    }

    private function departmentScope(string $alias): string
    {
        return $this->summaryDepartment === null ? '' : ' AND ' . $alias . '.department_id = ' . $this->db->escape($this->summaryDepartment);
    }

    public function assessmentSource($group, $org, bool $includeDetails = false)
    {
        $details = $includeDetails ? ", t.reason, t.rtl" : "";
        $group = $this->db->escape($group);
        $org = $this->db->escape($org);
        return "(SELECT t.group_id, t.org_id, t.referensi_id, t.bulan,
                t.bulan AS period_key, t.numerator, t.denumerator, t.active{$details}
            FROM dt01_qi_indikator_it t
            JOIN dt01_qi_indikator_hd h ON h.transaksi_id=t.referensi_id AND h.group_id=t.group_id AND h.org_id=t.org_id AND h.active='1' AND h.status_id='1' {$this->departmentScope('h')}
            INNER JOIN dt01_qi_indikator_ms m ON m.indikator_id=h.indikator_id AND m.group_id=h.group_id AND m.org_id=h.org_id AND m.active='1'
            JOIN dt01_qi_frekuensi_ms f ON f.frekuensi_id=m.frekuensi_id
            WHERE t.group_id={$group} AND t.org_id={$org} AND t.active='1'
            AND (LOWER(TRIM(f.frekuensi))='bulanan'
                OR (LOWER(TRIM(f.frekuensi)) IN ('triwulan','triwulanan') AND t.bulan IN ('03','06','09','12'))
                OR (LOWER(TRIM(f.frekuensi))='semester' AND t.bulan IN ('06','12'))
                OR (LOWER(TRIM(f.frekuensi)) IN ('tahun','tahunan') AND t.bulan='12'))
            UNION ALL
            SELECT t.group_id, t.org_id, t.referensi_id, DATE_FORMAT(t.tanggal,'%m') AS bulan,
                DATE_FORMAT(t.tanggal,'%Y-%m-%d') AS period_key, t.numerator, t.denumerator, '1' AS active{$details}
            FROM dt01_qi_penilaian_harian t
            JOIN dt01_qi_indikator_hd h ON h.transaksi_id=t.referensi_id AND h.group_id=t.group_id AND h.org_id=t.org_id AND h.active='1' AND h.status_id='1' {$this->departmentScope('h')}
            JOIN dt01_qi_periode_mutu p ON p.periode_id=h.periode_id
            INNER JOIN dt01_qi_indikator_ms m ON m.indikator_id=h.indikator_id AND m.group_id=h.group_id AND m.org_id=h.org_id AND m.active='1'
            JOIN dt01_qi_frekuensi_ms f ON f.frekuensi_id=m.frekuensi_id
            WHERE t.group_id={$group} AND t.org_id={$org} AND LOWER(TRIM(f.frekuensi))='harian'
                AND YEAR(t.tanggal)=p.tahun)";
    }

    public function departments($group, $org)
    {
        return $this->db->table('dt01_gen_department_ms')
            ->select('department_id, department')->where('group_id', $group)->where('org_id', $org)
            ->where('active', '1')->orderBy('department')->get()->getResult();
    }

    public function timeliness($group, $org, $year)
    {
        $deadlineDay = null;
        if ($this->db->tableExists('dt01_qi_input_setting')) {
            $setting = $this->db->table('dt01_qi_input_setting')->select('deadline_day')
                ->where('group_id', $group)->where('org_id', $org)->get()->getRow();
            $deadlineDay = $setting ? $setting->deadline_day : null;
        }
        $references = $this->db->query("SELECT h.transaksi_id, h.department_id, d.department, f.frekuensi
            FROM dt01_qi_indikator_hd h
            JOIN dt01_qi_periode_mutu p ON p.periode_id=h.periode_id AND p.active='1'
            LEFT JOIN dt01_gen_department_ms d ON d.department_id=h.department_id AND d.group_id=h.group_id AND d.org_id=h.org_id
            INNER JOIN dt01_qi_indikator_ms i ON i.indikator_id=h.indikator_id AND i.group_id=h.group_id AND i.org_id=h.org_id AND i.active='1'
            LEFT JOIN dt01_qi_frekuensi_ms f ON f.frekuensi_id=i.frekuensi_id
            WHERE h.active='1' AND h.status_id='1' {$this->departmentScope('h')} AND h.group_id=? AND h.org_id=? AND p.tahun=?", [$group, $org, $year])->getResult();
        $submissions = [];
        foreach (['dt01_qi_indikator_it' => 'bulan', 'dt01_qi_penilaian_harian' => 'tanggal'] as $table => $key) {
            $active = $key === 'bulan' ? " AND t.active='1'" : '';
            $rows = $this->db->query("SELECT t.referensi_id, t.{$key} AS period_key, t.first_submitted_at
                FROM {$table} t
                JOIN dt01_qi_indikator_hd h ON h.transaksi_id=t.referensi_id AND h.group_id=t.group_id AND h.org_id=t.org_id AND h.active='1' AND h.status_id='1' {$this->departmentScope('h')}
                JOIN dt01_qi_periode_mutu p ON p.periode_id=h.periode_id
                INNER JOIN dt01_qi_indikator_ms visible_master ON visible_master.indikator_id=h.indikator_id AND visible_master.group_id=h.group_id AND visible_master.org_id=h.org_id AND visible_master.active='1'
                WHERE t.group_id=? AND t.org_id=? AND p.tahun=? {$active}
                    AND t.numerator IS NOT NULL AND t.denumerator IS NOT NULL", [$group, $org, $year])->getResult();
            foreach ($rows as $row) $submissions[$row->referensi_id][(string) $row->period_key] = $row->first_submitted_at;
        }
        $units = [];
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta'));
        foreach ($references as $reference) {
            $id = (string) $reference->department_id;
            if (!isset($units[$id])) {
                $units[$id] = ['department' => $reference->department, 'ontime' => 0, 'late' => 0, 'missing' => 0, 'unknown' => 0, 'pending' => 0, 'unsupported' => 0];
            }
            try {
                $periods = \Modules\Qi\Libraries\AssessmentPeriod::periods($reference->frekuensi, $year);
            } catch (\InvalidArgumentException $exception) {
                $units[$id]['unsupported']++;
                continue;
            }
            $values = $submissions[$reference->transaksi_id] ?? [];
            foreach ($periods as $period) {
                $hasValue = array_key_exists($period['key'], $values);
                $status = \Modules\Qi\Libraries\SubmissionTimeliness::status($period, $year, $values[$period['key']] ?? null, $hasValue, $now, $deadlineDay);
                if ($status === 'missing') $status = 'late';
                $units[$id][$status]++;
            }
        }
        foreach ($units as &$unit) {
            $eligible = $unit['ontime'] + $unit['late'];
            $unit['rate'] = $eligible ? round(100 * $unit['ontime'] / $eligible, 2) : null;
        }
        unset($unit);
        return array_values($units);
    }

    public function overdueIndicators($groupId, $orgId, $year, bool $allMissing = false)
    {
        $settings = new \Modules\Organization\Models\SettingModel();
        if (!$allMissing && !$settings->ready()) return [];
        $setting = $allMissing ? null : $settings->setting();
        if (!$allMissing && (!$setting || $setting->deadline_day === null)) return [];

        $grants = [];
        foreach ($allMissing ? [] : $settings->activeGrantExpiries() as $grant) {
            $grants[$grant->department_id] = $grant->expires_at;
        }
        $source = $this->assessmentSource($groupId, $orgId);
        $rows = $this->db->query("SELECT a.transaksi_id AS transaksi_id, a.department_id AS department_id,
                d.department AS department, i.indikator_code AS indikator_code, i.indikator AS indikator,
                j.jenis AS jenis, f.frekuensi
            FROM dt01_qi_indikator_hd a
            INNER JOIN dt01_qi_periode_mutu p ON p.periode_id=a.periode_id AND p.active='1' AND p.tahun=?
            INNER JOIN dt01_gen_department_ms d ON d.department_id=a.department_id AND d.group_id=a.group_id AND d.org_id=a.org_id AND d.active='1'
            INNER JOIN dt01_qi_indikator_ms i ON i.indikator_id=a.indikator_id AND i.group_id=a.group_id AND i.org_id=a.org_id AND i.active='1'
            LEFT JOIN dt01_qi_frekuensi_ms f ON f.frekuensi_id=i.frekuensi_id
            LEFT JOIN dt01_qi_jenis_indikator_ms j ON j.jenis_indikator_id=i.jenis_indikator_id
            LEFT JOIN {$source} it ON it.referensi_id=a.transaksi_id AND it.group_id=a.group_id AND it.org_id=a.org_id AND it.active='1'
            WHERE a.active='1' AND a.status_id='1' {$this->departmentScope('a')} AND a.group_id=? AND a.org_id=?
            GROUP BY a.transaksi_id, a.department_id, d.department, i.indikator_code, i.indikator, j.jenis, f.frekuensi
            ORDER BY d.department, i.indikator_code, i.indikator", [$year, $groupId, $orgId])->getResult();
        $submittedByReference = [];
        foreach ($this->db->query("SELECT t.referensi_id, t.period_key FROM {$source} t
            JOIN dt01_qi_indikator_hd h ON h.transaksi_id=t.referensi_id AND h.group_id=t.group_id AND h.org_id=t.org_id AND h.active='1' AND h.status_id='1' {$this->departmentScope('h')}
            JOIN dt01_qi_periode_mutu p ON p.periode_id=h.periode_id
            WHERE p.tahun=? AND t.numerator IS NOT NULL AND t.denumerator IS NOT NULL", [$year])->getResult() as $entry) {
            $submittedByReference[$entry->referensi_id][] = $entry->period_key;
        }
        $result = [];
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta'));
        foreach ($rows as $row) {
            $months = [];
            $periodStatuses = [];
            $submitted = $submittedByReference[$row->transaksi_id] ?? [];
            try {
                $periods = \Modules\Qi\Libraries\AssessmentPeriod::periods($row->frekuensi, $year);
            } catch (\InvalidArgumentException $exception) {
                continue;
            }
            foreach ($periods as $period) {
                $filled = in_array($period['key'], $submitted, true);
                if ($allMissing) {
                    $start = strlen($period['key']) > 2
                        ? new \DateTimeImmutable($period['key'], $now->getTimezone())
                        : new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $period['month']), $now->getTimezone());
                    $periodStatuses[] = [
                        'label' => $period['label'],
                        'status' => $filled ? 'filled' : ($now < $start ? 'upcoming' : 'missing'),
                    ];
                }
                if ($filled) continue;
                if ($allMissing || (\Modules\Organization\Services\IndicatorDeadline::hasStarted($year, $period['month'], $now)
                    && !\Modules\Organization\Services\IndicatorDeadline::allows($year, $period['month'], $setting->deadline_day, $now, $grants[$row->department_id] ?? null))) {
                    $months[] = $period['label'];
                }
            }
            if (!$months && !$allMissing) continue;
            $row->overdue_months = $months;
            if ($allMissing) $row->assessment_periods = $periodStatuses;
            $result[] = $row;
        }
        return $result;
    }

    function periods($groupid,$orgid){
        $query =
                "
                    select a.periode_id, tahun
                    from dt01_qi_periode_mutu a
                    where a.active='1'
                    and   a.status_id in ('3','4')
                    and   a.group_id='".$groupid."'
                    and   a.org_id='".$orgid."'
                    order by tahun desc
                ";

        $recordset = $this->db->query($query);
        return $recordset->getResult();
    }

    public function summaryRows($groupid, $orgid, $year)
    {
        $source = $this->assessmentSource($groupid, $orgid);
        $sql = "
            SELECT
                a.transaksi_id,
                a.indikator_id,
                a.department_id,
                d.department,
                i.indikator_code,
                i.indikator,
                i.jenis_indikator_id,
                COALESCE(j.jenis, 'Lainnya') AS jenis,
                CASE
                    WHEN LOWER(COALESCE(j.jenis, '')) LIKE '%nasional%' THEN 'Nasional Mutu'
                    ELSE 'Departemen'
                END AS kategori,
                a.target,
                i.target_capaian,
                f.frekuensi,
                i.dimensi_mutu_keselamatan,
                i.dimensi_mutu_waktu,
                i.dimensi_mutu_efektif,
                i.dimensi_mutu_efesien,
                i.dimensi_mutu_pasien,
                i.dimensi_mutu_integrasi,
                CONCAT(s.satuan, ' /', s.keterangan) AS satuan,
                COUNT(DISTINCT CASE WHEN it.bulan IS NOT NULL THEN it.bulan END) AS jumlah_bulan,
                COUNT(DISTINCT CASE WHEN it.bulan IS NOT NULL THEN CONCAT(it.referensi_id, '-', it.period_key) END) AS jumlah_penilaian,
                SUM(COALESCE(it.numerator, 0)) AS total_numerator,
                SUM(COALESCE(it.denumerator, 0)) AS total_denominator,
                COUNT(CASE WHEN it.bulan IS NOT NULL AND it.numerator IS NOT NULL AND it.denumerator IS NOT NULL AND a.target IS NOT NULL AND UPPER(TRIM(i.target_capaian)) IN ('L','H') THEN 1 END) AS jumlah_dinilai_target,
                SUM(CASE
                    WHEN it.bulan IS NULL OR it.numerator IS NULL OR it.denumerator IS NULL OR a.target IS NULL THEN 0
                    WHEN UPPER(TRIM(COALESCE(i.target_capaian,''))) NOT IN ('L','H') THEN 0
                    WHEN UPPER(TRIM(i.target_capaian)) = 'L' THEN CASE WHEN
                        (CASE WHEN it.numerator = 0 AND it.denumerator = 0 THEN 100 WHEN it.denumerator = 0 THEN 0 ELSE LEAST(100, it.numerator / it.denumerator * 100) END) <= a.target THEN 1 ELSE 0 END
                    ELSE CASE WHEN
                        (CASE WHEN it.numerator = 0 AND it.denumerator = 0 THEN 100 WHEN it.denumerator = 0 THEN 0 ELSE LEAST(100, it.numerator / it.denumerator * 100) END) >= a.target THEN 1 ELSE 0 END
                END) AS jumlah_memenuhi_target,
                ROUND(AVG(
                    CASE
                        WHEN it.bulan IS NULL THEN NULL
                        WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100
                        WHEN COALESCE(it.denumerator, 0) = 0 THEN 0
                        ELSE LEAST(100, (it.numerator / it.denumerator) * 100)
                    END
                ), 2) AS rata_pencapaian
            FROM dt01_qi_indikator_hd a
            INNER JOIN dt01_qi_periode_mutu p
                ON p.periode_id = a.periode_id
                AND p.active = '1'
                AND p.tahun = ?
            LEFT JOIN dt01_gen_department_ms d
                ON d.department_id = a.department_id
            INNER JOIN dt01_qi_indikator_ms i ON i.indikator_id=a.indikator_id AND i.group_id=a.group_id AND i.org_id=a.org_id AND i.active='1'
            LEFT JOIN dt01_qi_frekuensi_ms f ON f.frekuensi_id=i.frekuensi_id
            LEFT JOIN dt01_qi_jenis_indikator_ms j
                ON j.jenis_indikator_id = i.jenis_indikator_id
            LEFT JOIN dt01_qi_satuan_ms s
                ON s.satuan_id = i.satuan_id
            LEFT JOIN {$source} it
                ON it.referensi_id = a.transaksi_id
                AND it.active = '1'
                AND it.group_id = a.group_id
                AND it.org_id = a.org_id
            WHERE a.active = '1' AND a.status_id = '1' {$this->departmentScope('a')}
                AND a.group_id = ?
                AND a.org_id = ?
            GROUP BY
                a.transaksi_id,
                a.indikator_id,
                a.department_id,
                d.department,
                i.indikator_code,
                i.indikator,
                i.jenis_indikator_id,
                j.jenis,
                a.target,
                i.target_capaian,
                f.frekuensi,
                i.dimensi_mutu_keselamatan,
                i.dimensi_mutu_waktu,
                i.dimensi_mutu_efektif,
                i.dimensi_mutu_efesien,
                i.dimensi_mutu_pasien,
                i.dimensi_mutu_integrasi,
                s.satuan,
                s.keterangan
            ORDER BY kategori, d.department, i.indikator_code, i.indikator
        ";

        $rows = $this->db->query($sql, [$year, $groupid, $orgid])->getResult();
        foreach ($rows as $row) {
            if (!property_exists($row, 'frekuensi')) continue;
            try {
                $row->jumlah_periode = count(\Modules\Qi\Libraries\AssessmentPeriod::periods($row->frekuensi, $year));
            } catch (\InvalidArgumentException $exception) {
                $row->jumlah_periode = null;
            }
        }
        return $rows;
    }

    public function monthlyTrend($groupid, $orgid, $year, bool $perIndicator = false)
    {
        $source = $this->assessmentSource($groupid, $orgid);
        $indicatorSelect = $perIndicator ? 'a.indikator_id, i.indikator, i.indikator_code,' : '';
        $indicatorGroup = $perIndicator ? ', a.indikator_id, i.indikator, i.indikator_code' : '';
        $sql = "
            SELECT
                it.bulan, {$indicatorSelect}
                CASE
                    WHEN LOWER(COALESCE(j.jenis, '')) LIKE '%nasional%' THEN 'Nasional Mutu'
                    ELSE 'Departemen'
                END AS kategori,
                COUNT(CASE WHEN it.bulan IS NOT NULL AND it.numerator IS NOT NULL AND it.denumerator IS NOT NULL AND a.target IS NOT NULL AND UPPER(TRIM(i.target_capaian)) IN ('L','H') THEN 1 END) AS jumlah_dinilai_target,
                SUM(CASE
                    WHEN it.bulan IS NULL OR it.numerator IS NULL OR it.denumerator IS NULL OR a.target IS NULL THEN 0
                    WHEN UPPER(TRIM(COALESCE(i.target_capaian,''))) NOT IN ('L','H') THEN 0
                    WHEN UPPER(TRIM(i.target_capaian)) = 'L' THEN CASE WHEN
                        (CASE WHEN it.numerator = 0 AND it.denumerator = 0 THEN 100 WHEN it.denumerator = 0 THEN 0 ELSE LEAST(100, it.numerator / it.denumerator * 100) END) <= a.target THEN 1 ELSE 0 END
                    ELSE CASE WHEN
                        (CASE WHEN it.numerator = 0 AND it.denumerator = 0 THEN 100 WHEN it.denumerator = 0 THEN 0 ELSE LEAST(100, it.numerator / it.denumerator * 100) END) >= a.target THEN 1 ELSE 0 END
                END) AS jumlah_memenuhi_target,
                ROUND(AVG(
                    CASE
                        WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100
                        WHEN COALESCE(it.denumerator, 0) = 0 THEN 0
                        ELSE (it.numerator / it.denumerator) * 100
                    END
                ), 2) AS rata_pencapaian,
                COUNT(DISTINCT CONCAT(a.transaksi_id, '-', it.period_key)) AS jumlah_penilaian
            FROM {$source} it
            INNER JOIN dt01_qi_indikator_hd a
                ON a.transaksi_id = it.referensi_id
                AND a.group_id = it.group_id
                AND a.org_id = it.org_id
                AND a.active = '1' AND a.status_id = '1' {$this->departmentScope('a')}
            INNER JOIN dt01_qi_periode_mutu p
                ON p.periode_id = a.periode_id
                AND p.active = '1'
                AND p.tahun = ?
            INNER JOIN dt01_qi_indikator_ms i ON i.indikator_id=a.indikator_id AND i.group_id=a.group_id AND i.org_id=a.org_id AND i.active='1'
            LEFT JOIN dt01_qi_frekuensi_ms f ON f.frekuensi_id=i.frekuensi_id
            LEFT JOIN dt01_qi_jenis_indikator_ms j
                ON j.jenis_indikator_id = i.jenis_indikator_id
            WHERE a.group_id = ?
                AND it.active = '1'
                AND a.org_id = ?
            GROUP BY it.bulan, kategori {$indicatorGroup}
            ORDER BY it.bulan, kategori
        ";

        $rows = $this->db->query($sql, [$year, $groupid, $orgid])->getResult();
        foreach ($rows as $row) {
            if (!property_exists($row, 'frekuensi')) continue;
            try {
                $row->jumlah_periode = count(\Modules\Qi\Libraries\AssessmentPeriod::periods($row->frekuensi, $year));
            } catch (\InvalidArgumentException $exception) {
                $row->jumlah_periode = null;
            }
        }
        return $rows;
    }

    public function compareIndicatorPeriods($groupid, $orgid, $indicatorId, $departmentId)
    {
        $departmentCondition = $departmentId === '' ? 'AND a.department_id IS NULL' : 'AND a.department_id = ?';
        $bindings = [$groupid, $orgid, $indicatorId];
        if ($departmentId !== '') {
            $bindings[] = $departmentId;
        }
        $source = $this->assessmentSource($groupid, $orgid);
        $sql = "
            SELECT
                p.periode_id,
                p.tahun,
                d.department,
                i.indikator_code,
                i.indikator,
                a.target,
                i.target_capaian,
                f.frekuensi,
                CONCAT(s.satuan, ' /', s.keterangan) AS satuan,
                COUNT(DISTINCT CASE WHEN it.bulan IS NOT NULL THEN it.bulan END) AS jumlah_bulan,
                COUNT(DISTINCT CASE WHEN it.bulan IS NOT NULL THEN CONCAT(it.referensi_id, '-', it.period_key) END) AS jumlah_penilaian,
                SUM(COALESCE(it.numerator, 0)) AS total_numerator,
                SUM(COALESCE(it.denumerator, 0)) AS total_denominator,
                ROUND(AVG(
                    CASE
                        WHEN it.bulan IS NULL THEN NULL
                        WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100
                        WHEN COALESCE(it.denumerator, 0) = 0 THEN 0
                        ELSE LEAST(100, (it.numerator / it.denumerator) * 100)
                    END
                ), 2) AS rata_pencapaian
            FROM dt01_qi_indikator_hd a
            INNER JOIN dt01_qi_periode_mutu p
                ON p.periode_id = a.periode_id
                AND p.active = '1'
                AND p.status_id IN ('3', '4')
            LEFT JOIN dt01_gen_department_ms d ON d.department_id = a.department_id
            INNER JOIN dt01_qi_indikator_ms i ON i.indikator_id=a.indikator_id AND i.group_id=a.group_id AND i.org_id=a.org_id AND i.active='1'
            LEFT JOIN dt01_qi_frekuensi_ms f ON f.frekuensi_id=i.frekuensi_id
            LEFT JOIN dt01_qi_satuan_ms s ON s.satuan_id = i.satuan_id
            LEFT JOIN {$source} it
                ON it.referensi_id = a.transaksi_id
                AND it.active = '1'
                AND it.group_id = a.group_id
                AND it.org_id = a.org_id
            WHERE a.active = '1' AND a.status_id = '1' {$this->departmentScope('a')}
                AND a.group_id = ?
                AND a.org_id = ?
                AND a.indikator_id = ?
                {$departmentCondition}
            GROUP BY p.periode_id, p.tahun, d.department, i.indikator_code, i.indikator,
                a.target, i.target_capaian, f.frekuensi, s.satuan, s.keterangan
            ORDER BY p.tahun ASC
        ";

        return $this->db->query($sql, $bindings)->getResult();
    }
}
