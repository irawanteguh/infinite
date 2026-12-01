<?php

namespace Modules\Organization\Controllers;

use App\Controllers\BaseController;
use Modules\Organization\Models\DepartmentModel;

class Department extends BaseController{

    protected $md;

    public function __construct(){
        $this->md = new DepartmentModel();
    }

    public function index(){
        $data = $this->loadcombobox();
        return view('template/dashboard-light-aside', [
            'contents' => view('Modules\Organization\Views\v_department', $data)
        ]);
    }

    private function loadcombobox(){
        $resultdatamasteruser     = $this->md->datamasteruser(session()->get('groupid'), session()->get('orgid'));

        $data['datamasteruser'] = '';
        foreach ($resultdatamasteruser as $row) {
            $data['datamasteruser'] .= '<option value="' . $row->user_id . '">' . $row->name . '</option>';
        }

        return $data;
    }

    public function datamasterdepartment(){
        $result = $this->md->datamasterdepartment(session()->get('groupid'), session()->get('orgid'));

        if (!empty($result)) {
            $json["responseCode"]   = "00";
            $json["responseHead"]   = "success";
            $json["responseDesc"]   = "Data found";
            $json["responseResult"] = app_with_avatar_files($result, ['last_update_by', 'user_id'], ['memberdepartment' => 3]);
        } else {
            $json["responseCode"]   = "01";
            $json["responseHead"]   = "info";
            $json["responseDesc"]   = "No data found";
        }

        return response()->setJSON($json);
    }

    public function updatedepartment(){
        $departmentid = request()->getPost('departmentid');
        $active       = request()->getPost('active');

        if (empty($departmentid)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Department ID is required.'
            ]);
        }

        $dataupdate['active'] = $active;

        if ($this->md->updatemasterdepartment($departmentid, $dataupdate)) {
            $json["responseCode"] = "00";
            $json["responseHead"] = "success";
            $json["responseDesc"] = $active == "1" ? "Department has been activated successfully." : "Department has been deactivated successfully.";
        } else {
            $json["responseCode"] = "01";
            $json["responseHead"] = "info";
            $json["responseDesc"] = "Failed to update Department activation status.";
        }

        return response()->setJSON($json);
    }

    public function membercandidates()
    {
        $departmentId = request()->getGet('department_id');
        $groupId = (string) session()->get('groupid');
        $orgId = (string) session()->get('orgid');
        if ($groupId === '' || $orgId === '' || !$this->validMemberId($departmentId)) {
            return response()->setStatusCode(422)->setJSON(['message' => 'Departemen tidak valid.']);
        }

        return response()->setJSON([
            'members' => $this->md->memberCandidates($groupId, $orgId, $departmentId),
        ]);
    }

    public function addmember()
    {
        if (strtoupper(request()->getMethod()) !== 'POST') {
            return response()->setStatusCode(405)->setJSON(['message' => 'Gunakan POST.']);
        }

        try {
            service('security')->verify(request());
        } catch (\CodeIgniter\Security\Exceptions\SecurityException $exception) {
            return response()->setStatusCode(403)->setJSON(['message' => 'Sesi formulir berakhir. Muat ulang halaman.']);
        }

        $departmentId = request()->getPost('department_id');
        $userId = request()->getPost('user_id');
        $groupId = (string) session()->get('groupid');
        $orgId = (string) session()->get('orgid');
        $actor = (string) session()->get('userid');
        $result = ['csrf_hash' => csrf_hash()];
        if ($groupId === '' || $orgId === '' || $actor === '' || !$this->validMemberId($departmentId) || !$this->validMemberId($userId)) {
            return response()->setStatusCode(422)->setJSON($result + ['message' => 'Pilih departemen dan pengguna yang valid.']);
        }

        if (!$this->md->addMember($groupId, $orgId, $departmentId, $userId, $actor)) {
            return response()->setStatusCode(409)->setJSON($result + ['message' => 'Pengguna sudah terdaftar atau tidak memenuhi syarat untuk departemen ini.']);
        }

        return response()->setJSON($result + ['message' => 'Anggota tambahan berhasil disimpan.']);
    }

    private function validMemberId($id): bool
    {
        return is_string($id) && preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $id) === 1;
    }

    public function addmasterdepartment(){
        $departmentid = generateuuid();
        $userid       = request()->getPost("modal_add_department_headdepartment");

        $datainsert = [
            'GROUP_ID'       => session()->get('groupid'),
            'ORG_ID'         => session()->get('orgid'),
            'DEPARTMENT_ID'  => $departmentid,
            'DEPARTMENT'     => request()->getPost("modal_add_department_department"),
            'USER_ID'        => $userid,
            'CREATED_BY'     => session()->get('userid'),
            'LAST_UPDATE_BY' => session()->get('userid')
        ];

        if($this->md->addmasterdepartment($datainsert)){

            $dataupdateuser['department_id'] = $departmentid;
            $this->md->updatemasteruser($userid, $dataupdateuser);

            $json['responseCode']="00";
            $json['responseHead']="success";
            $json['responseDesc']="Data Updated Successfully";
        }else{
            $json['responseCode']="01";
            $json['responseHead']="info";
            $json['responseDesc']="Data failed to update";
        }

        return response()->setJSON($json);
    }

    public function editmasterdepartment(){
        $departmentid = request()->getPost("modal_edit_masterdepartment_departmentid");
        $userid       = request()->getPost("modal_edit_masterdepartment_headdepartment");

        $dataupdate = [
            'DEPARTMENT'                => request()->getPost("modal_edit_masterdepartment_department"),
            'USER_ID'                   => $userid,
            'LAST_UPDATE_BY'            => session()->get('userid'),
            'LAST_UPDATE_DATE'          => date('Y-m-d H:i:s')
        ];

        if($this->md->updatemasterdepartment($departmentid, $dataupdate)){

            $dataupdateuser['department_id'] = $departmentid;
            $this->md->updatemasteruser($userid, $dataupdateuser);

            $json['responseCode']="00";
            $json['responseHead']="success";
            $json['responseDesc']="Data Updated Successfully";
        }else{
            $json['responseCode']="01";
            $json['responseHead']="info";
            $json['responseDesc']="Data failed to update";
        }

        return response()->setJSON($json);
    }

}
