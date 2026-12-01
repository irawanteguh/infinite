<section class="app-filter-card mb-5" aria-labelledby="indikator-status-title">
    <div class="app-filter-heading">
        <h2 id="indikator-status-title">Filter indikator unit</h2>
        <p>Pilih departemen dan status persetujuan untuk periode yang dipilih pada toolbar.</p>
    </div>
    <div class="app-filter-fields">
        <div class="w-100 mw-350px">
            <label class="form-label" for="indikatorunit-department">Departemen</label>
            <select id="indikatorunit-department" class="form-select form-select-solid" data-control="select2" data-hide-search="true">
                <option value="">Semua departemen</option>
                <?php foreach (($departmentOptions ?? []) as $department): ?>
                <option value="<?= esc($department->department_id, 'attr') ?>"><?= esc($department->department) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="app-filter-options" role="group" aria-label="Status persetujuan">
        <?php foreach (['' => 'Semua', '0' => 'Pending', '1' => 'Approve', '9' => 'Decline'] as $value => $label): ?>
        <button type="button" class="btn btn-sm app-filter-option" data-unit-approval-status="<?= $value ?>" aria-pressed="<?= (string) $value === '1' ? 'true' : 'false' ?>"><?= $label ?></button>
        <?php endforeach; ?>
    </div></div>
    <div class="app-filter-scope" id="indikator-status-scope" role="status"></div>
</section>
<div class="card app-table-card" aria-labelledby="indikator-unit-title">
    <div class="card-header app-table-heading">
        <div>
            <h2 id="indikator-unit-title" class="app-table-title">Indikator mutu unit</h2>
            <p class="app-table-description">Tinjau target, capaian pengukuran, status persetujuan, dan PIC indikator setiap departemen.</p>
        </div>
        <div class="app-table-search">
            <label for="searchtable" class="visually-hidden">Cari indikator atau departemen</label>
            <input type="search" data-kt-customer-table-filter="search" class="form-control form-control-solid" placeholder="Cari indikator atau departemen" id="searchtable">
        </div>
    </div>

    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed gy-2 fs-8" id="dataindikatorunit_table">
                <thead>
                    <tr class="fw-bolder text-muted bg-light">
                        <th class="text-start ps-4 rounded-start">#</th>
                        <th>Indikator</th>
                        <th>Periode</th>
                        <th>Frekuensi pelaporan</th>
                        <th>Departemen</th>
                        <th>Target</th>
                        <th>Capaian pengukuran</th>
                        <th>Status persetujuan</th>
                        <th>PIC indikator</th>
                        <th class="text-end pe-4 rounded-end">Actions</th>
                    </tr>
                </thead>
                <tbody class="fw-bold text-gray-600" id="resultdataindikatorunit"></tbody>
            </table>
        </div>
    </div>
</div>
