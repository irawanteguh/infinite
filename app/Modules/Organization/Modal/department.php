
<div class="modal fade" id="modal_add_department_member" tabindex="-1" aria-labelledby="department-member-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="department-member-form" method="post"
              action="<?= esc(site_url('organization/department/addmember'), 'attr') ?>"
              data-candidates-url="<?= esc(site_url('organization/department/membercandidates'), 'attr') ?>">
            <div class="modal-header">
                <h2 class="modal-title fs-4" id="department-member-title">Tambah anggota</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="department_id">
                <input type="hidden" id="department-member-csrf" name="<?= esc(csrf_token(), 'attr') ?>" value="<?= esc(csrf_hash(), 'attr') ?>">
                <p>Departemen utama pengguna tetap sama.</p>
                <label class="form-label required" for="department-member-user">Pengguna</label>
                <select class="form-select form-select-solid" name="user_id" id="department-member-user"
                        data-control="select2" data-dropdown-parent="#modal_add_department_member" required disabled>
                    <option value="">Pilih pengguna</option>
                </select>
                <p class="text-muted mt-3 mb-0" id="department-member-status" role="status"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary" disabled>Simpan anggota</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade od-user-modal" id="modal_add_department" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header pb-0">
                <h1 class="mb-3">Tambah departemen</h1>
                <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                    <span class="svg-icon svg-icon-1">
                        <i class="bi bi-x-lg"></i>
                    </span>
                </div>
            </div>
            <form action="<?php echo base_url();?>index.php/qi/masterdepartment/addmasterdepartment" id="formaddmasterdepartment">
                <div class="modal-body">

                    <div class="text-start mb-7">
                        <div class="text-muted fw-bold fs-6">
                            Lengkapi nama departemen dan pilih kepala departemen.
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <label class="required form-label fw-bold">Departemen</label>
                            <input type="text" class="form-control form-control-solid" id="modal_add_department_department" name="modal_add_department_department" maxlength="1000" placeholder="Masukkan nama departemen" required>
                        </div>
                        <div class="col-md-6 mb-5">
                            <label class="required form-label fw-bold">Kepala departemen</label>
                            <select class="form-select form-select-solid" data-control="select2" data-dropdown-parent="#modal_add_department" id="modal_add_department_headdepartment" name="modal_add_department_headdepartment" data-placeholder="Pilih kepala departemen" required>
                                <?php echo $datamasteruser;?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-1">  
                    <input class="btn btn-light-primary" id="btnproses" type="submit" value="Simpan departemen" name="simpan" >            
                </div>  
            </form>  
        </div>
    </div>
</div>

<div class="modal fade od-user-modal" id="modal_edit_masterdepartment" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header pb-0">
                <h1 class="mb-3">Ubah departemen</h1>
                <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                    <span class="svg-icon svg-icon-1">
                        <i class="bi bi-x-lg"></i>
                    </span>
                </div>
            </div>
            <form action="<?php echo base_url();?>index.php/qi/masterdepartment/editmasterdepartment" id="formeditmasterdepartment">
                <input type="hidden" id="modal_edit_masterdepartment_departmentid" name="modal_edit_masterdepartment_departmentid">
                <div class="modal-body">

                    <div class="text-start mb-7">
                        <div class="text-muted fw-bold fs-6">
                            Lengkapi nama departemen dan pilih kepala departemen.
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <label class="required form-label fw-bold">Departemen</label>
                            <input type="text" class="form-control form-control-solid" id="modal_edit_masterdepartment_department" name="modal_edit_masterdepartment_department" maxlength="1000" placeholder="Masukkan nama departemen" required>
                        </div>
                        <div class="col-md-6 mb-5">
                            <label class="required form-label fw-bold">Kepala departemen</label>
                            <select class="form-select form-select-solid" data-control="select2" data-dropdown-parent="#modal_edit_masterdepartment" id="modal_edit_masterdepartment_headdepartment" name="modal_edit_masterdepartment_headdepartment" data-placeholder="Pilih kepala departemen" required>
                                <?php echo $datamasteruser;?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-1">  
                    <input class="btn btn-light-primary" id="btnproses" type="submit" value="Simpan departemen" name="simpan" >            
                </div>  
            </form>  
        </div>
    </div>
</div>
