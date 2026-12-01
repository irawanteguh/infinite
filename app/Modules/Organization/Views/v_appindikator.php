<section class="app-filter-card mb-5" aria-labelledby="approval-filter-title">
    <div class="app-filter-heading">
        <h2 id="approval-filter-title">Filter status persetujuan</h2>
        <p>Pilih status untuk menampilkan pengajuan pada periode di toolbar.</p>
    </div>
    <div class="app-filter-fields">
        <div class="app-filter-options" role="group" aria-label="Status indikator">
            <?php foreach (['' => 'Semua', '0' => 'Submitted', '1' => 'Approve', '9' => 'Decline'] as $value => $label): ?>
            <button type="button" class="btn btn-sm app-filter-option" data-approval-status="<?= $value ?>" aria-pressed="<?= (string) $value === '0' ? 'true' : 'false' ?>"><?= $label ?></button>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="app-filter-scope" id="approval-filter-scope" role="status"></div>
</section>
<div class="card app-table-card">
    <div class="card-header app-table-heading">
        <div>
            <h2 class="app-table-title">Daftar pengajuan indikator</h2>
            <p class="app-table-description">Periksa rincian pengajuan dan pilih Approve atau Decline melalui Actions.</p>
        </div>
        <div class="card-title">
            <div class="d-flex align-items-center position-relative my-1">
                <span class="svg-icon svg-icon-1 position-absolute ms-6">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <rect opacity="0.5" x="17.0365" y="15.1223" width="8.15546" height="2" rx="1" transform="rotate(45 17.0365 15.1223)" fill="black"></rect>
                        <path d="M11 19C6.55556 19 3 15.4444 3 11C3 6.55556 6.55556 3 11 3C15.4444 3 19 6.55556 19 11C19 15.4444 15.4444 19 11 19ZM11 5C7.53333 5 5 7.53333 5 11C5 14.4667 7.53333 17 11 17C14.4667 17 17 14.4667 17 11C17 7.53333 14.4667 5 11 5Z" fill="black"></path>
                    </svg>
                </span>
                <input type="text" data-kt-customer-table-filter="search" class="form-control form-control-solid w-250px ps-15" placeholder="Search Data" id="searchtable">
            </div>
        </div>
    </div>

    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed gy-2 fs-8" id="datamasterindikator_table">
                <thead>
                    <tr class="fw-bolder text-muted bg-light">
                        <th class="text-start ps-4 rounded-start">#</th>
                        <th>Period</th>
                        <th>Department</th>
                        <th>Code</th>
                        <th>Indikator</th>
                        <!-- <th>Dasar Pemikiran / Tujuan</th>
                        <th>Numerator / Denumerator</th>
                        <th>Inklusi / Eksklusi</th>
                        <th>Satuan</th> -->
                        <th>Status</th>
                        <th>Validation By</th>
                        <th>Created By</th>
                        <th class="text-end pe-4 rounded-end">Actions</th>
                    </tr>
                </thead>
                <tbody class="fw-bold text-gray-600" id="resultdatamasterindikator"></tbody>
            </table>
        </div>
    </div>
</div>
