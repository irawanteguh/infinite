<?php

namespace Modules\Organization\Controllers;

use App\Controllers\BaseController;
use Modules\Organization\Models\AppindikatorModel;

class Appindikator extends BaseController{

    protected $md;

    public function __construct(){
        $this->md = new AppindikatorModel();
    }

    public function index(){
        $data = $this->loadcombobox();
        return view('template/dashboard-light-aside', [
            'contents' => view('Modules\Organization\Views\v_appindikator', $data)
        ]);
    }

    private function loadcombobox(){
        $resultPeriode = $this->md->periode();

        $data['periode'] = '';
        foreach ($resultPeriode as $row) {
            $data['periode'] .= '<option value="' . $row->periode . '">' . $row->periode . '</option>';
        }

        return $data;
    }

    public function datamasterindikator(){
        $result = $this->md->datamasterindikator(session()->get('groupid'), session()->get('orgid'), request()->getPost('selectperiode'));

        if (!empty($result)) {
            $json["responseCode"]   = "00";
            $json["responseHead"]   = "success";
            $json["responseDesc"]   = "Data found";
            $json["responseResult"] = app_with_avatar_files($result, ['approval_by', 'created_by']);
        } else {
            $json["responseCode"]   = "01";
            $json["responseHead"]   = "info";
            $json["responseDesc"]   = "No data found";
        }

        return response()->setJSON($json);
    }

    public function updateapproval(){
        $transaksiid = request()->getPost('transaksiid');
        $status      = request()->getPost('status');
        if (!is_string($transaksiid) || strlen($transaksiid) > 64 || !in_array($status, ['1', '9'], true)) {
            return response()->setStatusCode(422)->setJSON(['responseCode' => '01', 'responseDesc' => 'Pilihan persetujuan tidak valid.']);
        }

        $dataupdate['status_id']     = $status;
        $dataupdate['approval_by']   = session()->get('userid');
        $dataupdate['approval_date'] = date('Y-m-d H:i:s');

        if($this->md->updateindikator($transaksiid,$dataupdate,session()->get('groupid'),session()->get('orgid'))){
            $json["responseCode"] = "00";
            $json["responseHead"] = "success";
            $json["responseDesc"] = $status == "1" ? "Indicator has been approved successfully." : "Indicator has been declined successfully.";
        }else{
            $json["responseCode"] = "01";
            $json["responseHead"] = "info";
            $json["responseDesc"] = "Failed to update Indicator status.";
        }

        return response()->setJSON($json);
    }

    

}
