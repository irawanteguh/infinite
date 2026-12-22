<div class="modal fade pe-master-modal" id="pe-question-modal" tabindex="-1" aria-labelledby="pe-question-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <form id="pe-question-form">
            <div class="modal-header"><h3 id="pe-question-title" class="modal-title">Tambah pertanyaan</h3><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none pe-form-error" role="alert"></div>
                <input type="hidden" name="question_id"><input type="hidden" name="instrument_id">
                <div class="text-muted mb-5" id="pe-question-instrument"></div>
                <div class="row g-4 mb-5">
                    <div class="col-sm-3"><label for="pe-sort-order" class="form-label required">Urutan</label><input id="pe-sort-order" name="sort_order" type="number" min="1" max="9999" required class="form-control form-control-solid"></div>
                    <div class="col-sm-9"><label for="pe-domain" class="form-label required">Domain</label><select id="pe-domain" name="domain_id" required class="form-select form-select-solid"><option value="">Pilih domain</option></select><div class="form-text">Kelola pilihan melalui tombol Master domain pada halaman utama.</div></div>
                </div>
                <div class="mb-5"><label for="pe-question-text" class="form-label required">Pertanyaan / pernyataan</label><textarea id="pe-question-text" name="question" rows="4" maxlength="4000" required class="form-control form-control-solid" placeholder="Masukkan pernyataan yang akan dinilai pasien"></textarea></div>
                <div class="mb-5"><label for="pe-question-active" class="form-label">Status</label><select id="pe-question-active" name="active" class="form-select form-select-solid"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                <div class="bg-light rounded p-4 text-gray-600">Pilihan dan skala jawaban mengikuti masing-masing pertanyaan pada instrumen. Nonaktifkan pertanyaan bila tidak digunakan.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan pertanyaan</button></div>
        </form>
    </div></div>
</div>
<div class="modal fade pe-master-modal" id="pe-domain-modal" tabindex="-1" aria-labelledby="pe-domain-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h3 id="pe-domain-title" class="modal-title">Master domain</h3><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <form id="pe-domain-form" class="border rounded p-5 mb-6">
                <h4 id="pe-domain-form-title" class="mb-4">Tambah domain</h4>
                <div class="alert alert-danger d-none pe-form-error" role="alert"></div>
                <input type="hidden" name="domain_id">
                <div class="row g-4 mb-4">
                    <div class="col-sm-8"><label for="pe-domain-name" class="form-label required">Nama domain</label><input id="pe-domain-name" name="name" maxlength="150" required class="form-control form-control-solid"></div>
                    <div class="col-sm-4"><label for="pe-domain-active" class="form-label">Status</label><select id="pe-domain-active" name="active" class="form-select form-select-solid"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                </div>
                <div class="d-flex gap-2"><button type="submit" class="btn btn-sm btn-primary">Simpan domain</button><button type="button" id="pe-domain-reset" class="btn btn-sm btn-light">Batal / tambah baru</button></div>
            </form>
            <div class="table-responsive"><table class="table table-row-dashed align-middle gy-2 fs-8"><thead><tr class="fw-bold text-muted"><th>Domain</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody id="pe-domain-list"></tbody></table></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
    </div></div>
</div>
<div class="modal fade pe-master-modal" id="pe-instrument-modal" tabindex="-1" aria-labelledby="pe-instrument-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <form id="pe-instrument-form">
            <div class="modal-header"><h3 id="pe-instrument-title" class="modal-title">Tambah instrumen</h3><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none pe-form-error" role="alert"></div>
                <input type="hidden" name="instrument_id">
                <div class="row g-4 mb-5">
                    <div class="col-sm-8"><label for="pe-instrument-code" class="form-label required">Kode</label><input id="pe-instrument-code" name="code" maxlength="50" pattern="[A-Z0-9_-]+" title="Gunakan huruf kapital, angka, garis bawah, atau tanda hubung" required class="form-control form-control-solid" placeholder="Contoh: PROM_SC"></div>
                    <div class="col-sm-4"><label for="pe-instrument-type" class="form-label required">Jenis</label><select id="pe-instrument-type" name="type" class="form-select form-select-solid"><option value="SKM">SKM</option><option value="PREM">PREM</option><option value="PROM">PROM</option></select></div>
                </div>
                <fieldset id="pe-prom-services" class="mb-5 d-none">
                    <legend class="fs-6 required">Jenis layanan PROM</legend>
                    <?php foreach (['IGD' => 'IGD', 'RJ' => 'Rawat Jalan', 'RI' => 'Rawat Inap'] as $value => $label): ?>
                    <label class="form-check d-inline-flex align-items-center gap-2 me-4"><input class="form-check-input" type="checkbox" name="prom_services[]" value="<?= $value ?>"><span><?= $label ?></span></label>
                    <?php endforeach; ?>
                    <div class="form-text">Pilih minimal satu layanan.</div>
                </fieldset>
                <fieldset id="pe-prem-skm-services" class="mb-5 d-none" disabled>
                    <legend class="fs-6">Gabungkan dengan SKM</legend>
                    <input type="hidden" name="edit_skm_services" value="1">
                    <?php foreach (\Modules\Pe\Config\GeneralQuestionnaires::PREM_LINKS as $service => $field): ?>
                        <label class="form-check d-inline-flex align-items-center gap-2 me-4">
                            <input class="form-check-input" type="checkbox" name="skm_services[]" value="<?= esc($service, 'attr') ?>" data-link-field="<?= esc($field, 'attr') ?>">
                            <span><?= esc(\Modules\Pe\Config\GeneralQuestionnaires::SERVICES[$service]['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <div class="form-text">Setiap layanan hanya dapat ditautkan ke satu instrumen PREM per organisasi. Layanan tanpa tautan selesai setelah SKM.</div>
                </fieldset>
                <p id="pe-prem-skm-unavailable" class="alert alert-warning d-none" role="status">Tautan SKM belum dapat diubah. Hubungi administrator untuk menerapkan migrasi tautan PREM dan SKM.</p>
                <div class="mb-5"><label for="pe-instrument-name" class="form-label required">Nama instrumen</label><input id="pe-instrument-name" name="name" maxlength="200" required class="form-control form-control-solid"></div>
                <div class="mb-5"><label for="pe-instrument-respondent" class="form-label required">Responden</label><input id="pe-instrument-respondent" name="respondent" maxlength="200" required class="form-control form-control-solid" placeholder="Contoh: Pasien/ibu sendiri"></div>
                <div class="mb-5"><label for="pe-instrument-measurement" class="form-label required">Waktu pengukuran</label><textarea id="pe-instrument-measurement" name="measurement" rows="2" maxlength="255" required class="form-control form-control-solid" placeholder="Contoh: T0 sebelum operasi; T1 saat pulang"></textarea></div>
                <div id="pe-skm-publication" class="mb-5 d-none">
                    <label for="pe-skm-service" class="form-label required">Jenis pelayanan SKM</label>
                    <select id="pe-skm-service" name="skm_service" class="form-select form-select-solid mb-4">
                        <option value="">Pilih jenis pelayanan</option>
                        <option value="IGD">IGD</option>
                        <option value="RI">Rawat Inap (RI)</option>
                        <option value="RJ">Rawat Jalan (RJ)</option>
                    </select>
                    <label class="form-check d-flex align-items-center gap-3"><input id="pe-skm-published" name="skm_published" value="1" type="checkbox" class="form-check-input"><span>Tampilkan di halaman SKM &amp; PREM</span></label>
                    <div class="form-text">Pilih versi kuesioner yang ingin dipublikasikan. Kuesioner harus aktif dan memiliki pertanyaan aktif.</div>
                </div>
                <div><label for="pe-instrument-active" class="form-label">Status</label><select id="pe-instrument-active" name="active" class="form-select form-select-solid"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan instrumen</button></div>
        </form>
    </div></div>
</div>
<div class="modal fade pe-master-modal" id="pe-preview-modal" tabindex="-1" aria-labelledby="pe-preview-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h3 id="pe-preview-title" class="modal-title">Pratinjau kuesioner</h3><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body"><div class="alert alert-primary">Pratinjau pertanyaan aktif. Jawaban pada tampilan ini tidak disimpan.</div><div id="pe-preview-content"></div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
    </div></div>
</div>
