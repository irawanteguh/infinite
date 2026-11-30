<div id="eoc-page" data-url="<?= site_url('satusehat/eoc') ?>" data-csrf="<?= csrf_hash() ?>" class="d-flex flex-column gap-6">
    <header class="app-geometric-banner app-module-banner p-6 p-md-8"><div class="app-banner-heading"><h1>EpisodeOfCare</h1><p>Kelola episode pelayanan ANC dan Neonate pada SATUSEHAT.</p></div></header>
    <div id="eoc-message" class="alert alert-info" role="status" hidden></div>

    <section class="card app-table-card"><div class="card-header app-table-heading"><div><h2 class="app-table-title">Daftar episode pasien</h2><p class="app-table-description">EpisodeOfCare tersimpan sesuai organisasi dan environment terpilih, disinkronkan otomatis dari SATUSEHAT.</p></div></div>
        <div class="card-body"><table id="eoc-table" class="table fs-8 gy-2 align-middle" data-datatable="manual"><thead><tr><th>ID EOC</th><th>Nomor</th><th>Pasien</th><th>Jenis</th><th>Status</th><th>Mulai</th><th>Selesai</th></tr></thead><tbody></tbody></table></div>
    </section>
</div>
<div class="modal fade" id="eoc-add-modal" tabindex="-1" aria-labelledby="eoc-add-title" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h2 id="eoc-add-title" class="modal-title">Tambah EpisodeOfCare</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <form id="eoc-form"><div class="modal-body">
        <div class="row g-5 mb-5">
            <div class="col-12"><label class="form-label required" for="eoc-patient">Pasien dari master</label><select id="eoc-patient" class="form-select" required><option value="">Pilih pasien</option></select></div>
        </div>
        <p id="eoc-context" class="text-muted"></p><div id="eoc-form-message" class="alert alert-warning" role="status" hidden></div>
        <div class="mb-5"><label for="eoc-number" class="form-label required">Nomor EOC</label><input id="eoc-number" name="number" class="form-control" maxlength="100" required readonly placeholder="Dibuat otomatis"></div>
        <div class="mb-5"><label for="eoc-type" class="form-label required">Jenis episode</label><select id="eoc-type" name="type" class="form-select" required><option value="Neonate">Neonate</option><option value="ANC">ANC</option></select></div>
        <div><label for="eoc-start" class="form-label required">Waktu mulai</label><input id="eoc-start" name="start" class="form-control" type="datetime-local" required><p class="form-text">Waktu mengikuti zona waktu perangkat dan dikirim dalam UTC.</p></div>
    </div><div class="modal-footer"><button class="btn btn-light-primary" type="button" data-bs-dismiss="modal">Batal</button><button id="eoc-save" class="btn btn-primary" type="submit">Simpan ke SATUSEHAT</button></div></form>
</div></div></div>
<div class="modal fade" id="eoc-json-modal" tabindex="-1" aria-labelledby="eoc-json-title" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 id="eoc-json-title" class="modal-title">Response SATUSEHAT</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><p id="eoc-http"></p><div class="app-json-viewer border rounded" tabindex="0" role="region" aria-label="Response body JSON"><pre class="app-json-lines" id="eoc-json-lines" aria-hidden="true"></pre><pre class="app-json-code"><code id="eoc-json"></code></pre></div></div></div></div></div>
