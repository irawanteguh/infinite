<?php

namespace Modules\Organization\Models;

use CodeIgniter\Model;

class DepartmentModel extends Model{
    protected $DBGroup = 'tests';

    function datamasteruser($groupid,$orgid){
        $query =
                "
                    select a.user_id, name
                    from dt01_gen_user_data a
                    where a.active='1'
                    and   a.group_id = ?
                    and   a.org_id = ?
                    order by name asc
                ";

        $recordset = $this->db->query($query, [$groupid, $orgid]);
        return $recordset->getResult();
    }
    
    function datamasterdepartment($groupid,$orgid){
        $query =
                "
                    select a.department_id, department, user_id, last_update_by, active, date_format(a.last_update_date, '%d.%m.%Y %H:%i:%s')dibuattgl,
                        (select name from dt01_gen_user_data where user_id=a.user_id)pic,
                        (select email from dt01_gen_user_data where user_id=a.user_id)emailpic,
                        (select name from dt01_gen_user_data where user_id=a.last_update_by)dibuatoleh,

                        (
                            select group_concat(
                                x.user_id, ':',
                                x.name
                                separator ';'
                            )
                            from dt01_gen_user_data x
                            where x.active = '1'
                            and x.group_id = a.group_id and x.org_id = a.org_id
                            and (a.user_id is null or x.user_id <> a.user_id)
                            and (
                                x.department_id = a.department_id or exists (
                                    select 1 from dt01_gen_department_member m
                                    where m.group_id = a.group_id and m.org_id = a.org_id
                                    and m.department_id = a.department_id and m.user_id = x.user_id
                                )
                            )
                        ) as memberdepartment

                    from dt01_gen_department_ms a
                    where a.group_id = ?
                    and   a.org_id = ?
                    order by last_update_date desc
                ";

        $recordset = $this->db->query($query, [$groupid, $orgid]);
        return $recordset->getResult();
    }

    public function memberCandidates(string $groupId, string $orgId, string $departmentId): array
    {
        return $this->db->query(
            "SELECT u.user_id, u.name
             FROM dt01_gen_department_ms d
             JOIN dt01_gen_user_data u ON u.group_id = d.group_id AND u.org_id = d.org_id
             WHERE d.group_id = ? AND d.org_id = ? AND d.department_id = ? AND d.active = '1'
               AND u.active = '1' AND (u.department_id IS NULL OR u.department_id <> d.department_id)
               AND (d.user_id IS NULL OR d.user_id <> u.user_id)
               AND NOT EXISTS (
                   SELECT 1 FROM dt01_gen_department_member m
                   WHERE m.group_id = d.group_id AND m.org_id = d.org_id
                     AND m.department_id = d.department_id AND m.user_id = u.user_id
               )
             ORDER BY u.name, u.user_id",
            [$groupId, $orgId, $departmentId]
        )->getResultArray();
    }

    public function addMember(string $groupId, string $orgId, string $departmentId, string $userId, string $actor): bool
    {
        $saved = $this->db->query(
            "INSERT INTO dt01_gen_department_member (group_id, org_id, department_id, user_id, created_by, created_at)
             SELECT d.group_id, d.org_id, d.department_id, u.user_id, ?, ?
             FROM dt01_gen_department_ms d
             JOIN dt01_gen_user_data u ON u.group_id = d.group_id AND u.org_id = d.org_id AND u.user_id = ?
             WHERE d.group_id = ? AND d.org_id = ? AND d.department_id = ? AND d.active = '1'
               AND u.active = '1' AND (u.department_id IS NULL OR u.department_id <> d.department_id)
               AND (d.user_id IS NULL OR d.user_id <> u.user_id)
             ON DUPLICATE KEY UPDATE user_id = dt01_gen_department_member.user_id",
            [$actor, date('Y-m-d H:i:s'), $userId, $groupId, $orgId, $departmentId]
        );

        return $saved && $this->db->affectedRows() === 1;
    }

    public function updatemasterdepartment($departmentid, $data){
        return $this->db->table('dt01_gen_department_ms')->where('department_id', $departmentid)->update($data);
    }

    public function addmasterdepartment($data){
        return $this->db->table('dt01_gen_department_ms')->insert($data);
    }

    public function updatemasteruser($userid, $data){
        return $this->db->table('dt01_gen_user_data')->where('user_id', $userid)->update($data);
    }

}
