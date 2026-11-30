<div id="organization-page" data-url="<?= esc(site_url('satusehat/organization'), 'attr') ?>" data-csrf="<?= esc(csrf_hash(), 'attr') ?>">
    <div id="organization-message" class="alert alert-danger" role="status" <?= $loadError === '' ? 'hidden' : '' ?>><?= esc($loadError) ?></div>
    <section class="card app-table-card">
        <div class="card-header app-table-heading">
            <div><h2 class="app-table-title">Daftar Organization</h2><p class="app-table-description">Hierarki organisasi dan suborganisasi sesuai relasi induknya pada environment terpilih.</p></div>
            <div class="app-table-search"><input id="organization-search" class="form-control" type="search" placeholder="Cari Organization" aria-label="Cari Organization"></div>
        </div>
        <div class="card-body"><table id="organization-table" class="table table-row-dashed align-middle w-100 fs-8 gy-2" data-datatable="manual">
            <thead><tr><th>Organisasi / suborganisasi</th><th>ID Organization</th><th>Kode</th><th>Jenis</th><th>Induk</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody></tbody>
        </table></div>
    </section>
    <div id="organization-modal" class="modal fade" tabindex="-1" aria-labelledby="organization-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form id="organization-form" class="modal-content">
            <div class="modal-header"><h2 id="organization-title" class="modal-title fs-4">Tambah Organization</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <p id="organization-form-environment" class="text-muted"></p>
                <div id="organization-form-message" class="alert alert-danger" role="alert" hidden></div>
                <div class="mb-5"><label for="organization-code" class="form-label required">Kode internal</label><input id="organization-code" name="code" class="form-control" maxlength="100" required></div>
                <div class="mb-5"><label for="organization-name" class="form-label required">Nama Organization</label><input id="organization-name" name="name" class="form-control" maxlength="200" required></div>
                <div class="mb-5"><label for="organization-part-of" class="form-label required">Part of · induk langsung</label><select id="organization-part-of" name="part_of" class="form-select" required><option value="">Pilih induk Organization</option></select><div class="form-text">Pilih organisasi induk atau departemen di atasnya.</div></div>
                <label for="organization-type"  class="form-label required">Jenis Organization</label>
                <select id="organization-type" name="type" class="form-select" required><option value="">Pilih jenis</option><option value="dept">Hospital Department</option><option value="team">Organizational team</option><option value="other">Other</option></select>
                <div class="mt-5"><label for="organization-active" class="form-label required">Status</label><select id="organization-active" name="active" class="form-select"><option value="true">Aktif</option><option value="false">Nonaktif</option></select></div>
                <div class="separator my-6"></div><h3 class="fs-5">Kontak</h3><div class="row g-5">
                <?php foreach (['phone' => ['Telepon', 'text'], 'email' => ['Email', 'email'], 'url' => ['Website', 'text']] as $key => [$label, $type]): ?>
                    <div class="col-md-6"><label for="organization-<?= $key ?>" class="form-label"><?= esc($label) ?></label><input id="organization-<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" class="form-control" maxlength="200"></div>
                <?php endforeach ?></div>
                <div class="separator my-6"></div><h3 class="fs-5">Alamat kerja</h3><div class="row g-5">
                    <div class="col-12"><label for="organization-address" class="form-label">Alamat</label><textarea id="organization-address" name="address" class="form-control" maxlength="500" rows="2"></textarea></div>
                <?php foreach (['city' => ['Kota / kabupaten', 200], 'postal_code' => ['Kode pos', 10], 'province' => ['Kode provinsi', 2], 'city_code' => ['Kode kota / kabupaten', 4], 'district' => ['Kode kecamatan', 6], 'village' => ['Kode kelurahan / desa', 10]] as $key => [$label, $max]): ?>
                    <div class="col-md-6"><label for="organization-<?= $key ?>" class="form-label"><?= esc($label) ?></label><input id="organization-<?= $key ?>" name="<?= $key ?>" class="form-control" maxlength="<?= $max ?>"></div>
                <?php endforeach ?></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan ke SATUSEHAT</button></div>
        </form></div>
    </div>
</div>

<div id="organization-response-modal" class="modal fade" tabindex="-1" aria-labelledby="organization-response-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h2 id="organization-response-title" class="modal-title">Response SATUSEHAT</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <p id="organization-response-http" role="status" class="fw-semibold"></p>
            <div id="organization-response-message" class="alert alert-danger" role="alert" hidden></div>
            <ul class="nav nav-tabs app-nav-tabs mb-5" role="tablist" aria-label="Detail pengiriman SATUSEHAT">
                <?php foreach (['request' => 'Request body', 'response' => 'Response body'] as $key => $label): ?>
                <li class="nav-item" role="presentation"><button id="organization-<?= $key ?>-tab" class="nav-link <?= $key === 'request' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#organization-<?= $key ?>-panel" type="button" role="tab" aria-controls="organization-<?= $key ?>-panel" aria-selected="<?= $key === 'request' ? 'true' : 'false' ?>"><?= $label ?></button></li>
                <?php endforeach ?>
            </ul>
            <div class="tab-content">
                <?php foreach (['request' => 'Request body', 'response' => 'Response body'] as $key => $label): ?>
                <div id="organization-<?= $key ?>-panel" class="tab-pane fade <?= $key === 'request' ? 'show active' : '' ?>" role="tabpanel" aria-labelledby="organization-<?= $key ?>-tab" tabindex="0">
                    <div class="app-json-viewer border rounded" tabindex="0" role="region" aria-label="<?= $label ?> JSON"><pre id="organization-<?= $key ?>-lines" class="app-json-lines" aria-hidden="true"></pre><pre class="app-json-code"><code id="organization-<?= $key ?>-json"></code></pre></div>
                </div>
                <?php endforeach ?>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
    </div></div>
</div>
