<div id="location-page" data-url="<?= esc(site_url('satusehat/location'), 'attr') ?>" data-csrf="<?= esc(csrf_hash(), 'attr') ?>">
    <div id="location-message" class="alert alert-danger" role="status" <?= $loadError === '' ? 'hidden' : '' ?>><?= esc($loadError) ?></div>
    <section class="card app-table-card">
        <div class="card-header app-table-heading">
            <div><h2 class="app-table-title">Daftar Location</h2><p class="app-table-description">Hierarki lokasi berdasarkan partOf, dengan organisasi pengelola pada environment terpilih.</p></div>
            <div class="app-table-search"><input id="location-search" class="form-control" type="search" placeholder="Cari Location" aria-label="Cari Location"></div>
        </div>
        <div class="card-body"><table id="location-table" class="table table-row-dashed align-middle w-100 fs-8 gy-2" data-datatable="manual">
            <thead><tr><th>Lokasi / sublokasi</th><th>ID Location</th><th>Kode</th><th>Jenis</th><th>Organisasi pengelola</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody></tbody>
        </table></div>
    </section>
    <div id="location-modal" class="modal fade" tabindex="-1" aria-labelledby="location-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form id="location-form" class="modal-content">
            <div class="modal-header"><h2 id="location-title" class="modal-title fs-4">Tambah Location</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <p id="location-form-environment" class="text-muted"></p>
                <div id="location-form-message" class="alert alert-danger" role="alert" hidden></div>
                <div class="mb-5"><label for="location-code" class="form-label required">Kode internal</label><input id="location-code" name="code" class="form-control" maxlength="100" required></div>
                <div class="mb-5"><label for="location-name" class="form-label required">Nama Location</label><input id="location-name" name="name" class="form-control" maxlength="200" required></div>
                <div class="mb-5"><label for="location-part-of" class="form-label required">Managing organization</label><select id="location-part-of" name="part_of" class="form-select" required><option value="">Pilih organisasi pengelola</option></select></div>
                <div class="mb-5"><label for="location-parent-location" class="form-label">Induk lokasi</label><select id="location-parent-location" name="parent_location" class="form-select"><option value="">Tanpa induk lokasi</option></select><p class="form-text">Opsional, sesuai partOf lokasi sebenarnya.</p></div>
                <div class="mb-5"><label for="location-description" class="form-label">Deskripsi</label><textarea id="location-description" name="description" class="form-control" maxlength="1000" rows="2"></textarea></div>
                <div class="row g-5"><div class="col-md-6"><label for="location-type" class="form-label required">Tipe fisik lokasi</label><select id="location-type" name="type" class="form-select" required><option value="">Pilih jenis</option><?php foreach (['si'=>'Site','bu'=>'Building','lvl'=>'Level','ro'=>'Room','bd'=>'Bed','wa'=>'Ward','wi'=>'Wing','co'=>'Corridor','ve'=>'Vehicle','ho'=>'House','ca'=>'Cabinet','rd'=>'Road','area'=>'Area','jdn'=>'Jurisdiction'] as $code => $label): ?><option value="<?= $code ?>"><?= $label ?></option><?php endforeach ?></select></div>
                <div class="col-md-6"><label for="location-status" class="form-label required">Status</label><select id="location-status" name="status" class="form-select"><option value="active">Aktif</option><option value="inactive">Nonaktif</option><option value="suspended">Ditangguhkan</option></select></div>
                <div class="col-md-6"><label for="location-mode" class="form-label required">Mode</label><select id="location-mode" name="mode" class="form-select"><option value="instance">Instance</option><option value="kind">Kind</option></select></div></div>
                <div class="separator my-6"></div><h3 class="fs-5">Kontak</h3><div class="row g-5">
                <?php foreach (['phone' => ['Telepon', 'text'], 'fax' => ['Fax', 'text'], 'email' => ['Email', 'email'], 'url' => ['Website', 'text']] as $key => [$label, $type]): ?>
                    <div class="col-md-6"><label for="location-<?= $key ?>" class="form-label"><?= esc($label) ?></label><input id="location-<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" class="form-control" maxlength="200"></div>
                <?php endforeach ?></div>
                <div class="separator my-6"></div><h3 class="fs-5">Alamat kerja</h3><div class="row g-5">
                    <div class="col-12"><label for="location-address" class="form-label">Alamat</label><textarea id="location-address" name="address" class="form-control" maxlength="500" rows="2"></textarea></div>
                <?php foreach (['city' => ['Kota / kabupaten', 200], 'postal_code' => ['Kode pos', 10], 'province' => ['Kode provinsi', 2], 'city_code' => ['Kode kota / kabupaten', 4], 'district' => ['Kode kecamatan', 6], 'village' => ['Kode kelurahan / desa', 10], 'rt' => ['RT', 3], 'rw' => ['RW', 3]] as $key => [$label, $max]): ?>
                    <div class="col-md-6"><label for="location-<?= $key ?>" class="form-label"><?= esc($label) ?></label><input id="location-<?= $key ?>" name="<?= $key ?>" class="form-control" maxlength="<?= $max ?>"></div>
                <?php endforeach ?></div>
                <div class="separator my-6"></div><h3 class="fs-5">Posisi geografis</h3><p class="text-muted">Isi koordinat lokasi sebenarnya. Longitude −180 hingga 180; latitude −90 hingga 90.</p><div class="row g-5">
                <?php foreach (['longitude' => 'Longitude', 'latitude' => 'Latitude', 'altitude' => 'Altitude'] as $key => $label): ?><div class="col-md-4"><label for="location-<?= $key ?>" class="form-label"><?= $label ?></label><input id="location-<?= $key ?>" name="<?= $key ?>" type="number" step="any" <?= $key === 'longitude' ? 'min="-180" max="180"' : ($key === 'latitude' ? 'min="-90" max="90"' : '') ?> class="form-control"></div><?php endforeach ?></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan ke SATUSEHAT</button></div>
        </form></div>
    </div>
</div>

<div id="location-response-modal" class="modal fade" tabindex="-1" aria-labelledby="location-response-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h2 id="location-response-title" class="modal-title">Response SATUSEHAT</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <p id="location-response-http" role="status" class="fw-semibold"></p>
            <div id="location-response-message" class="alert alert-danger" role="alert" hidden></div>
            <ul class="nav nav-tabs app-nav-tabs mb-5" role="tablist" aria-label="Detail pengiriman SATUSEHAT">
                <?php foreach (['request' => 'Request body', 'response' => 'Response body'] as $key => $label): ?>
                <li class="nav-item" role="presentation"><button id="location-<?= $key ?>-tab" class="nav-link <?= $key === 'request' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#location-<?= $key ?>-panel" type="button" role="tab" aria-controls="location-<?= $key ?>-panel" aria-selected="<?= $key === 'request' ? 'true' : 'false' ?>"><?= $label ?></button></li>
                <?php endforeach ?>
            </ul>
            <div class="tab-content">
                <?php foreach (['request' => 'Request body', 'response' => 'Response body'] as $key => $label): ?>
                <div id="location-<?= $key ?>-panel" class="tab-pane fade <?= $key === 'request' ? 'show active' : '' ?>" role="tabpanel" aria-labelledby="location-<?= $key ?>-tab" tabindex="0">
                    <div class="app-json-viewer border rounded" tabindex="0" role="region" aria-label="<?= $label ?> JSON"><pre id="location-<?= $key ?>-lines" class="app-json-lines" aria-hidden="true"></pre><pre class="app-json-code"><code id="location-<?= $key ?>-json"></code></pre></div>
                </div>
                <?php endforeach ?>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
    </div></div>
</div>
