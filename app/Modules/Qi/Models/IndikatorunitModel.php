<?php

namespace Modules\Qi\Models;

use CodeIgniter\Model;

class IndikatorunitModel extends Model{
    protected $DBGroup = null;

    private function additionalMemberScope(string $departmentAlias, string $userId): string
    {
        if (!$this->db->tableExists('dt01_gen_department_member')) return '1=0';
        $user = $this->db->escape($userId);
        return "EXISTS (
            SELECT 1 FROM dt01_gen_department_member member
            JOIN dt01_gen_user_data member_user ON member_user.user_id=member.user_id
                AND member_user.group_id=member.group_id AND member_user.org_id=member.org_id AND member_user.active='1'
            WHERE member.group_id={$departmentAlias}.group_id AND member.org_id={$departmentAlias}.org_id
                AND member.department_id={$departmentAlias}.department_id AND member.user_id={$user}
        )";
    }

    function datamasterindikator($groupid,$orgid){
        $query =
                "
                    select a.indikator_id, indikator
                    from dt01_qi_indikator_ms a
                    where a.active='1'
                    and   a.group_id='".$groupid."'
                    and   a.org_id='".$orgid."'
                    order by indikator asc
                ";

        $recordset = $this->db->query($query);
        return $recordset->getResult();
    }

    public function filterPeriods($groupId, $orgId): array
    {
        return $this->db->table('dt01_qi_periode_mutu')
            ->select('periode_id, tahun')
            ->where('group_id', $groupId)
            ->where('org_id', $orgId)
            ->where('active', '1')
            ->orderBy('tahun', 'DESC')
            ->get()->getResult();
    }

    function datamasterperiodepelaporan($groupid,$orgid){
        $query =
                "
                    select a.periode_id, tahun
                    from dt01_qi_periode_mutu a
                    where a.active='1'
                    and   a.status_id='1'
                    and   a.group_id='".$groupid."'
                    and   a.org_id='".$orgid."'
                    order by tahun desc
                ";

        $recordset = $this->db->query($query);
        return $recordset->getResult();
    }

    function datamasterdepartment($groupid,$orgid,$userid){
        $memberScope = $this->additionalMemberScope('a', (string) $userid);
        $sql="SELECT a.department_id, a.department, a.user_id AS managerid
              FROM dt01_gen_department_ms a
              WHERE a.active='1' AND a.group_id=? AND a.org_id=?
              AND (a.user_id=? OR EXISTS (SELECT 1 FROM dt01_gen_user_data u WHERE u.user_id={$this->db->escape($userid)} AND u.group_id=a.group_id AND u.org_id=a.org_id AND u.department_id=a.department_id AND u.active='1') OR EXISTS (
                  SELECT 1 FROM dt01_qi_indikator_hd h
                  JOIN dt01_gen_user_data viewer ON viewer.user_id=h.pic
                    AND viewer.group_id=h.group_id AND viewer.org_id=h.org_id
                    AND viewer.department_id=h.department_id AND viewer.active='1'
                  WHERE h.department_id=a.department_id AND h.group_id=a.group_id
                    AND h.org_id=a.org_id AND h.active='1' AND h.pic=?
                    AND EXISTS (SELECT 1 FROM dt01_qi_indikator_ms m WHERE m.indikator_id=h.indikator_id AND m.group_id=h.group_id AND m.org_id=h.org_id AND m.active='1')
              ) OR {$memberScope}) ORDER BY a.department ASC";
        return $this->db->query($sql,[$groupid,$orgid,$userid,$userid])->getResult();
    }

    function datateam($groupid,$orgid,$userid){
        $query =
                "
                    select
                        group_concat(
                            distinct concat(
                                a.pic, ':',
                                u.name
                            )
                            order by u.name asc
                            separator ';'
                        ) as pic_list
                    from dt01_qi_indikator_hd a
                    INNER JOIN dt01_qi_indikator_ms visible_master ON visible_master.indikator_id=a.indikator_id AND visible_master.group_id=a.group_id AND visible_master.org_id=a.org_id AND visible_master.active='1'
                    left join dt01_gen_user_data u
                        on u.user_id = a.pic
                    where a.active = '1'
                        and a.group_id = '".$groupid."'
                        and a.org_id = '".$orgid."'
                        and a.department_id in (
                            select department_id
                            from dt01_gen_department_ms
                            where active = '1'
                                and group_id = '".$groupid."'
                                and org_id = '".$orgid."'
                                and user_id = '".$userid."'
                        );
                ";

        $recordset = $this->db->query($query);
        return $recordset->getResult();
    }

    function datauser($groupid,$orgid,$departmentid){
        $query =
                "
                    select a.user_id, name
                    from dt01_gen_user_data a
                    where a.active='1'
                    and   a.group_id='".$groupid."'
                    and   a.org_id='".$orgid."'
                    and   a.department_id='".$departmentid."'
                    order by name asc
                ";

        $recordset = $this->db->query($query);
        return $recordset->getResult();
    }

    private function indicatorReadScope(bool $includeMembers = false, string $userId = ''): string
    {
        $memberScope = $includeMembers ? ' OR ' . $this->additionalMemberScope('access_department', $userId) : '';
        return "EXISTS (SELECT 1 FROM dt01_qi_indikator_ms visible_master
            WHERE visible_master.indikator_id=a.indikator_id AND visible_master.group_id=a.group_id
              AND visible_master.org_id=a.org_id AND visible_master.active='1')
        AND EXISTS (
            SELECT 1 FROM dt01_gen_department_ms access_department
            WHERE access_department.department_id = a.department_id
              AND access_department.group_id = a.group_id
              AND access_department.org_id = a.org_id
              AND access_department.active = '1'
              AND (access_department.user_id = ? OR (
                  a.pic = ? AND EXISTS (
                      SELECT 1 FROM dt01_gen_user_data viewer
                      WHERE viewer.user_id = ? AND viewer.active = '1'
                        AND viewer.group_id = a.group_id AND viewer.org_id = a.org_id
                        AND viewer.department_id = a.department_id
                  )
              ) {$memberScope})
        )";
    }

    public function indicatorReadable($reference, $group, $org, $user, bool $includeMembers = false): bool
    {
        $sql="SELECT a.transaksi_id FROM dt01_qi_indikator_hd a
              WHERE a.transaksi_id=? AND a.group_id=? AND a.org_id=? AND a.active='1'
              AND ".$this->indicatorReadScope($includeMembers, (string) $user);
        return $this->db->query($sql,[$reference,$group,$org,$user,$user,$user])->getNumRows() === 1;
    }

    function dataindikatorunit($groupid,$orgid,$userid){
        $query =
                "
                    SELECT
                        a.transaksi_id,
                        a.periode_id,
                        a.target,
                        a.pic,
                        CASE WHEN ".$this->indicatorReadScope()." THEN 1 ELSE 0 END AS can_manage,
                        1 AS can_input,
                        a.status_id statusidindikatorunit,
                        a.department_id,
                        a.indikator_id,
                        DATE_FORMAT(a.created_date,'%d.%m.%Y %H:%i:%s') AS dibuattgl,

                        p.tahun,
                        p.status_id,
                        d.department,
                        u.name AS picname,

                        j.jenis,
                        i.indikator,
                        i.target_capaian,
                        f.frekuensi,
                        i.definisi,
                        i.dimensi_mutu_keselamatan,
                        i.dimensi_mutu_waktu,
                        i.dimensi_mutu_efektif,
                        i.dimensi_mutu_efesien,
                        i.dimensi_mutu_pasien,
                        i.dimensi_mutu_integrasi,

                        s.code AS statuscode,
                        s.master_name AS status,
                        s.description AS statusdescription,
                        s.color AS statuscolor,
                        s.icon AS statusicon,

                        sat.kode,

                        /* ===========================
                        NUMERATOR
                        =========================== */
                        MAX(CASE WHEN it.bulan='01' THEN it.numerator END) AS numerator01,
                        MAX(CASE WHEN it.bulan='02' THEN it.numerator END) AS numerator02,
                        MAX(CASE WHEN it.bulan='03' THEN it.numerator END) AS numerator03,
                        MAX(CASE WHEN it.bulan='04' THEN it.numerator END) AS numerator04,
                        MAX(CASE WHEN it.bulan='05' THEN it.numerator END) AS numerator05,
                        MAX(CASE WHEN it.bulan='06' THEN it.numerator END) AS numerator06,
                        MAX(CASE WHEN it.bulan='07' THEN it.numerator END) AS numerator07,
                        MAX(CASE WHEN it.bulan='08' THEN it.numerator END) AS numerator08,
                        MAX(CASE WHEN it.bulan='09' THEN it.numerator END) AS numerator09,
                        MAX(CASE WHEN it.bulan='10' THEN it.numerator END) AS numerator10,
                        MAX(CASE WHEN it.bulan='11' THEN it.numerator END) AS numerator11,
                        MAX(CASE WHEN it.bulan='12' THEN it.numerator END) AS numerator12,

                        /* ===========================
                        DENUMERATOR
                        =========================== */
                        MAX(CASE WHEN it.bulan='01' THEN it.denumerator END) AS denumerator01,
                        MAX(CASE WHEN it.bulan='02' THEN it.denumerator END) AS denumerator02,
                        MAX(CASE WHEN it.bulan='03' THEN it.denumerator END) AS denumerator03,
                        MAX(CASE WHEN it.bulan='04' THEN it.denumerator END) AS denumerator04,
                        MAX(CASE WHEN it.bulan='05' THEN it.denumerator END) AS denumerator05,
                        MAX(CASE WHEN it.bulan='06' THEN it.denumerator END) AS denumerator06,
                        MAX(CASE WHEN it.bulan='07' THEN it.denumerator END) AS denumerator07,
                        MAX(CASE WHEN it.bulan='08' THEN it.denumerator END) AS denumerator08,
                        MAX(CASE WHEN it.bulan='09' THEN it.denumerator END) AS denumerator09,
                        MAX(CASE WHEN it.bulan='10' THEN it.denumerator END) AS denumerator10,
                        MAX(CASE WHEN it.bulan='11' THEN it.denumerator END) AS denumerator11,
                        MAX(CASE WHEN it.bulan='12' THEN it.denumerator END) AS denumerator12,

                        /* ===========================
                        REASON
                        =========================== */
                        MAX(CASE WHEN it.bulan='01' THEN it.reason END) AS reason01,
                        MAX(CASE WHEN it.bulan='02' THEN it.reason END) AS reason02,
                        MAX(CASE WHEN it.bulan='03' THEN it.reason END) AS reason03,
                        MAX(CASE WHEN it.bulan='04' THEN it.reason END) AS reason04,
                        MAX(CASE WHEN it.bulan='05' THEN it.reason END) AS reason05,
                        MAX(CASE WHEN it.bulan='06' THEN it.reason END) AS reason06,
                        MAX(CASE WHEN it.bulan='07' THEN it.reason END) AS reason07,
                        MAX(CASE WHEN it.bulan='08' THEN it.reason END) AS reason08,
                        MAX(CASE WHEN it.bulan='09' THEN it.reason END) AS reason09,
                        MAX(CASE WHEN it.bulan='10' THEN it.reason END) AS reason10,
                        MAX(CASE WHEN it.bulan='11' THEN it.reason END) AS reason11,
                        MAX(CASE WHEN it.bulan='12' THEN it.reason END) AS reason12,

                        /* ===========================
                        RTL
                        =========================== */
                        MAX(CASE WHEN it.bulan='01' THEN it.rtl END) AS rtl01,
                        MAX(CASE WHEN it.bulan='02' THEN it.rtl END) AS rtl02,
                        MAX(CASE WHEN it.bulan='03' THEN it.rtl END) AS rtl03,
                        MAX(CASE WHEN it.bulan='04' THEN it.rtl END) AS rtl04,
                        MAX(CASE WHEN it.bulan='05' THEN it.rtl END) AS rtl05,
                        MAX(CASE WHEN it.bulan='06' THEN it.rtl END) AS rtl06,
                        MAX(CASE WHEN it.bulan='07' THEN it.rtl END) AS rtl07,
                        MAX(CASE WHEN it.bulan='08' THEN it.rtl END) AS rtl08,
                        MAX(CASE WHEN it.bulan='09' THEN it.rtl END) AS rtl09,
                        MAX(CASE WHEN it.bulan='10' THEN it.rtl END) AS rtl10,
                        MAX(CASE WHEN it.bulan='11' THEN it.rtl END) AS rtl11,
                        MAX(CASE WHEN it.bulan='12' THEN it.rtl END) AS rtl12,

                        /* ===========================
                        PENCAPAIAN (%)
                        =========================== */
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '01' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai01,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '02' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai02,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '03' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai03,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '04' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai04,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '05' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai05,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '06' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai06,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '07' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai07,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '08' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai08,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '09' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai09,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '10' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai10,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '11' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai11,
                        ROUND(LEAST(100, MAX(CASE WHEN it.bulan = '12' THEN CASE WHEN COALESCE(it.numerator, 0) = 0 AND COALESCE(it.denumerator, 0) = 0 THEN 100 WHEN COALESCE(it.denumerator, 0) = 0 THEN 0 ELSE (it.numerator / it.denumerator) * 100 END END)), 2) AS nilai12

                    FROM dt01_qi_indikator_hd a

                    LEFT JOIN dt01_qi_periode_mutu p
                        ON p.periode_id = a.periode_id

                    LEFT JOIN dt01_gen_master_ms s
                        ON s.code = p.status_id
                    AND s.active = '1'

                    LEFT JOIN dt01_gen_department_ms d
                        ON d.department_id = a.department_id

                    LEFT JOIN dt01_gen_user_data u
                        ON u.user_id = a.pic

                    INNER JOIN dt01_qi_indikator_ms i ON i.indikator_id=a.indikator_id AND i.group_id=a.group_id AND i.org_id=a.org_id AND i.active='1'

                    LEFT JOIN dt01_qi_frekuensi_ms f ON f.frekuensi_id = i.frekuensi_id
                    LEFT JOIN dt01_qi_jenis_indikator_ms j
                        ON j.jenis_indikator_id = i.jenis_indikator_id

                    LEFT JOIN dt01_qi_indikator_it it
                        ON it.referensi_id = a.transaksi_id
                        AND it.active = '1'
                    
                    LEFT JOIN dt01_qi_satuan_ms sat
                        ON sat.satuan_id = i.satuan_id

                    WHERE a.active = '1'
                    AND a.group_id=?
                    AND a.org_id=?
                    AND ".$this->indicatorReadScope(true, (string) $userid)."


                    GROUP BY
                        a.transaksi_id,
                        a.periode_id,
                        a.target,
                        a.pic,
                        a.created_date,
                        p.tahun,
                        p.status_id,
                        d.department,
                        u.name,
                        j.jenis,
                        i.indikator,
                        i.target_capaian,
                        f.frekuensi,
                        i.definisi,
                        i.dimensi_mutu_keselamatan,
                        i.dimensi_mutu_waktu,
                        i.dimensi_mutu_efektif,
                        i.dimensi_mutu_efesien,
                        i.dimensi_mutu_pasien,
                        i.dimensi_mutu_integrasi,
                        s.code,
                        s.master_name,
                        s.description,
                        s.color,
                        s.icon

                    order by p.tahun desc;
                ";

        $recordset = $this->db->query($query, [$userid, $userid, $userid, $groupid, $orgid, $userid, $userid, $userid]);
        $rows = $recordset->getResult();
        $dailyReferences = [];
        foreach ($rows as $row) {
            if (mb_strtolower(trim((string) $row->frekuensi)) === 'harian') $dailyReferences[] = $row->transaksi_id;
        }
        if ($dailyReferences) {
            $daily = $this->db->table('dt01_qi_penilaian_harian')
                ->select('referensi_id, tanggal, numerator, denumerator')
                ->where('group_id', $groupid)->where('org_id', $orgid)
                ->whereIn('referensi_id', $dailyReferences)->get()->getResultArray();
            $totals = [];
            foreach ($daily as $entry) {
                if ($entry['numerator'] === null || $entry['denumerator'] === null) continue;
                $key = $entry['referensi_id'];
                $yearMonth = substr($entry['tanggal'], 0, 7);
                if (!isset($totals[$key][$yearMonth])) $totals[$key][$yearMonth] = [0, 0];
                $totals[$key][$yearMonth][0] += (float) $entry['numerator'];
                $totals[$key][$yearMonth][1] += (float) $entry['denumerator'];
            }
            foreach ($rows as $row) {
                if (mb_strtolower(trim((string) $row->frekuensi)) !== 'harian') continue;
                for ($month = 1; $month <= 12; $month++) {
                    $suffix = sprintf('%02d', $month);
                    $total = $totals[$row->transaksi_id][$row->tahun . '-' . $suffix] ?? null;
                    $row->{'numerator' . $suffix} = $total[0] ?? null;
                    $row->{'denumerator' . $suffix} = $total[1] ?? null;
                    $row->{'nilai' . $suffix} = $total === null ? null : round($total[1] == 0
                        ? ($total[0] == 0 ? 100 : 0) : min(100, $total[0] / $total[1] * 100), 2);
                }
            }
        }
        return $rows;
    }

    function updateindikator($transaksiid, $data){
        return $this->db->table('dt01_qi_indikator_hd')->where('transaksi_id', $transaksiid)->update($data);
    }

    public function indicatorForPicChange($transaksiId, $groupId, $orgId, $userId)
    {
        $indicator = $this->db->table('dt01_qi_indikator_hd a')
            ->select('a.transaksi_id, a.department_id, a.pic')
            ->join('dt01_qi_periode_mutu p', 'p.periode_id = a.periode_id', 'inner')
            ->where('a.transaksi_id', $transaksiId)
            ->where('a.group_id', $groupId)
            ->where('a.org_id', $orgId)
            ->where('a.active', '1')
            ->where('a.status_id', '1')
            ->where('p.status_id', '3')
            ->get()->getRow();

        if (!$indicator || !$this->indicatorReadable($transaksiId, $groupId, $orgId, $userId)) {
            return null;
        }

        return $indicator;
    }

    public function canCreateForDepartment($departmentId, $groupId, $orgId, $userId): bool
    {
        $memberScope = $this->additionalMemberScope('d', (string) $userId);
        $sql = "SELECT 1 FROM dt01_gen_department_ms d
                WHERE d.department_id=? AND d.group_id=? AND d.org_id=? AND d.active='1'
                AND (d.user_id=? OR EXISTS (
                    SELECT 1 FROM dt01_gen_user_data u
                    WHERE u.user_id=? AND u.group_id=d.group_id AND u.org_id=d.org_id
                      AND u.department_id=d.department_id AND u.active='1'
                ) OR {$memberScope})";
        return (bool) $this->db->query($sql, [$departmentId, $groupId, $orgId, $userId, $userId])->getRow();
    }

    public function departmentManagedBy($departmentId, $groupId, $orgId, $userId)
    {
        return $this->db->table('dt01_gen_department_ms')
            ->where('department_id', $departmentId)
            ->where('group_id', $groupId)
            ->where('org_id', $orgId)
            ->where('user_id', $userId)
            ->where('active', '1')
            ->countAllResults() > 0;
    }

    public function usersForDepartment($groupId, $orgId, $departmentId)
    {
        return $this->db->table('dt01_gen_user_data')
            ->select('user_id, name')
            ->where('group_id', $groupId)
            ->where('org_id', $orgId)
            ->where('department_id', $departmentId)
            ->where('active', '1')
            ->orderBy('name', 'ASC')
            ->get()->getResult();
    }

    public function userBelongsToDepartment($userId, $groupId, $orgId, $departmentId)
    {
        return $this->db->table('dt01_gen_user_data')
            ->where('user_id', $userId)
            ->where('group_id', $groupId)
            ->where('org_id', $orgId)
            ->where('department_id', $departmentId)
            ->where('active', '1')
            ->countAllResults() > 0;
    }

    public function changeIndicatorPic($transaksiId, $userId, $groupId, $orgId, $actorId)
    {
        $indicator = $this->indicatorForPicChange($transaksiId, $groupId, $orgId, $actorId);
        if (!$indicator || !$this->userBelongsToDepartment($userId, $groupId, $orgId, $indicator->department_id)) {
            return false;
        }

        $updated = $this->db->table('dt01_qi_indikator_hd')
            ->where('transaksi_id', $transaksiId)
            ->where('group_id', $groupId)
            ->where('org_id', $orgId)
            ->where('department_id', $indicator->department_id)
            ->where('active', '1')
            ->where('status_id', '1')
            ->update([
                'pic' => $userId,
                'last_update_by' => $actorId,
                'last_update_date' => date('Y-m-d H:i:s'),
            ]);

        return $updated && $this->db->affectedRows() >= 0;
    }

    function insertindikatorunit($data){
        return $this->db->table('dt01_qi_indikator_hd')->insert($data);
    }

    function insertnilaiindikator($data){
        return $this->db->table('dt01_qi_indikator_it')->insert($data);
    }

    function indikatorBelongsTo($transaksiid, $indikatorid, $groupid, $orgid, $userid){
        $sql="SELECT a.transaksi_id FROM dt01_qi_indikator_hd a
              WHERE a.transaksi_id=? AND a.indikator_id=? AND a.group_id=? AND a.org_id=? AND a.active='1'
              AND ".$this->indicatorReadScope(true, (string) $userid);
        return $this->db->query($sql,[$transaksiid,$indikatorid,$groupid,$orgid,$userid,$userid,$userid])->getNumRows() === 1;
    }

    function indikatorReferenceBelongsTo($transaksiid, $groupid, $orgid, $userid){
        return $this->indicatorReadable($transaksiid,$groupid,$orgid,$userid);
    }

    public function canUpdateIndicatorDepartment($reference,$department,$group,$org,$user): bool
    {
        if(!$this->indicatorReadable($reference,$group,$org,$user)) return false;
        if($this->departmentManagedBy($department,$group,$org,$user)) return true;
        return $this->db->table('dt01_qi_indikator_hd')->where('transaksi_id',$reference)
            ->where('group_id',$group)->where('org_id',$org)->where('department_id',$department)
            ->where('active','1')->countAllResults() === 1;
    }

    public function assessmentDefinition($reference, $group, $org)
    {
        return $this->db->table('dt01_qi_indikator_hd a')
            ->select('f.frekuensi, p.tahun')
            ->join('dt01_qi_indikator_ms i', "i.indikator_id=a.indikator_id AND i.group_id=a.group_id AND i.org_id=a.org_id AND i.active='1'")
            ->join('dt01_qi_frekuensi_ms f', 'f.frekuensi_id = i.frekuensi_id')
            ->join('dt01_qi_periode_mutu p', 'p.periode_id = a.periode_id')
            ->where('a.transaksi_id', $reference)->where('a.group_id', $group)
            ->where('a.org_id', $org)->where('a.active', '1')->get()->getRow();
    }

    public function dailyAssessments($reference, $group, $org)
    {
        return $this->db->table('dt01_qi_penilaian_harian')
            ->where('referensi_id', $reference)->where('group_id', $group)
            ->where('org_id', $org)->get()->getResultArray();
    }

    public function saveDailyAssessment($data, $date)
    {
        $this->db->transBegin();
        try {
            // Serialize daily edits and their monthly aggregate on the owning indicator.
            $this->db->query('SELECT transaksi_id FROM dt01_qi_indikator_hd WHERE transaksi_id = ? AND group_id = ? AND org_id = ? FOR UPDATE',
                [$data['referensi_id'], $data['group_id'], $data['org_id']]);
            $scope = ['referensi_id' => $data['referensi_id'], 'group_id' => $data['group_id'], 'org_id' => $data['org_id']];
            $start = substr($date, 0, 7) . '-01';
            $end = (new \DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
            $hasDaily = $this->db->table('dt01_qi_penilaian_harian')->where($scope)
                ->where('tanggal >=', $start)->where('tanggal <', $end)->countAllResults();
            $hasMonthly = $this->db->table('dt01_qi_indikator_it')->where($scope)
                ->where('bulan', $data['bulan'])->where('active', '1')->countAllResults();
            if (!$hasDaily && $hasMonthly) {
                throw new \DomainException('Bulan ini sudah memiliki penilaian bulanan lama. Rekonsiliasi data lama diperlukan sebelum memulai input harian.');
            }
            $daily = $data;
            unset($daily['indikator_id'], $daily['bulan']);
            $daily['tanggal'] = $date;
            $scope = ['referensi_id' => $data['referensi_id'], 'group_id' => $data['group_id'], 'org_id' => $data['org_id']];
            $where = $scope + ['tanggal' => $date];
            $exists = $this->db->table('dt01_qi_penilaian_harian')->where($where)->countAllResults();
            if (!$exists) $daily['first_submitted_at'] = date('Y-m-d H:i:s');
            $saved = $exists
                ? $this->db->table('dt01_qi_penilaian_harian')->where($where)->update($daily)
                : $this->db->table('dt01_qi_penilaian_harian')->insert($daily);
            if (!$saved) {
                throw new \RuntimeException('Gagal menyimpan penilaian harian.');
            }
            $start = substr($date, 0, 7) . '-01';
            $end = (new \DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
            $totals = $this->db->table('dt01_qi_penilaian_harian')->selectSum('numerator')->selectSum('denumerator')
                ->where($scope)->where('tanggal >=', $start)->where('tanggal <', $end)->get()->getRowArray();
            $data['numerator'] = $totals['numerator'];
            $data['denumerator'] = $totals['denumerator'];
            $data['reason'] = null;
            $data['rtl'] = null;
            if (!$this->saveNilaiindikator($data) || !$this->db->transStatus()) {
                throw new \RuntimeException('Gagal menyimpan rekap bulanan.');
            }
            $this->db->transCommit();
            return true;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    function saveNilaiindikator($data){
        $builder = $this->db->table('dt01_qi_indikator_it');
        $exists = $builder->where('referensi_id', $data['referensi_id'])
            ->where('active', '1')
            ->where('bulan', $data['bulan'])
            ->where('group_id', $data['group_id'])
            ->where('org_id', $data['org_id'])
            ->countAllResults() > 0;

        if ($exists) {
            unset($data['created_by']);
            return $this->db->table('dt01_qi_indikator_it')
                ->where('active', '1')
                ->where('referensi_id', $data['referensi_id'])
                ->where('bulan', $data['bulan'])
                ->where('group_id', $data['group_id'])
                ->where('org_id', $data['org_id'])
                ->update($data);
        }

        $data['first_submitted_at'] = date('Y-m-d H:i:s');
        return $this->insertnilaiindikator($data);
    }

}
