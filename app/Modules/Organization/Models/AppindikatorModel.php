<?php

namespace Modules\Organization\Models;

use CodeIgniter\Model;

class AppindikatorModel extends Model{
    protected $DBGroup = null;

    function periode(){
        $query = "

                    select tahun periode
                    from dt01_qi_periode_mutu
                    where active='1'
                    and   status_id='2'
                    order by periode desc

                ";

        $recordset = $this->db->query($query);
        return $recordset->getResult();
    }

    function datamasterindikator($groupid,$orgid,$periode){
        $query =
                "
                    select  a.transaksi_id, approval_by, a.created_by, target, date_format(a.created_date, '%d.%m.%Y %H:%i:%s')dibuattgl, date_format(a.approval_date, '%d.%m.%Y %H:%i:%s')approvaldate, a.status_id as statusidindikatorunit,
                            b.indikator_code, indikator, definisi, dasar_pemikiran, formula, populasi, instrument, tujuan, numerator, denumerator, inklusi, eksklusi,
                            b.dimensi_mutu_keselamatan, dimensi_mutu_waktu, dimensi_mutu_efektif, dimensi_mutu_efesien, dimensi_mutu_pasien, dimensi_mutu_integrasi,
                            b.satuan_id, frekuensi_id, sumber_id, donabedian_id, target_capaian, benchmark_id,
                            c.department,
                            d.name as dibuatoleh,
                            concat(e.satuan,' /',e.keterangan) as satuan,
                            f.name as divalidasioleh,
                            g.jenis,
                            h.tahun
                        
                    from dt01_qi_indikator_hd a
                    join dt01_qi_indikator_ms b
                    on b.indikator_id=a.indikator_id
                    join dt01_gen_department_ms c
                    on c.department_id=a.department_id
                    join dt01_gen_user_data d
                    on d.user_id=a.created_by
                    left join dt01_qi_satuan_ms e
                    on e.satuan_id=b.satuan_id
                    left join dt01_gen_user_data f
                    on f.user_id=a.approval_by
                    left join dt01_qi_jenis_indikator_ms g
                    on g.jenis_indikator_id=b.jenis_indikator_id
                    join dt01_qi_periode_mutu h
                    on h.periode_id=a.periode_id
                    and h.tahun='".$periode."'
                    where a.active='1'
                    and   a.group_id='".$groupid."'
                    and   a.org_id='".$orgid."'
                    order by a.status_id asc, a.approval_date desc
                ";

        $recordset = $this->db->query($query);
        return $recordset->getResult();
    }

    public function updateindikator($transaksiid, $data, $group, $org){
        $allowed = $data['status_id'] === '9' ? ['0', '1'] : ['0'];
        $updated = $this->db->table('dt01_qi_indikator_hd')->where('transaksi_id', $transaksiid)
            ->where('group_id', $group)->where('org_id', $org)->where('active', '1')
            ->whereIn('status_id', $allowed)->update($data);
        return $updated && $this->db->affectedRows() === 1;
    }

}
