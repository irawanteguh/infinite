<input type="hidden" id="uuid" value="<?= esc($uuid, 'attr') ?>">

<div id="assessment-error" class="alert alert-warning" hidden role="alert"></div>
<p class="text-muted">Frekuensi pelaporan <strong id="assessment-frequency"></strong></p>
<div class="col-md-12 mb-5">
    <div class="card app-table-card" aria-labelledby="assessment-chart-title">
        <div class="card-header app-table-heading">
            <div>
                <h2 id="assessment-chart-title" class="app-table-title">Tren capaian indikator</h2>
                <p id="assessment-chart-description" class="app-table-description">Capaian pengukuran mengikuti frekuensi pelaporan indikator.</p>
            </div>
        </div>
        <div class="card-body pt-0">
            <div id="chartindikatormutu"></div>
        </div>
    </div>
</div>

<div class="col-md-12 mb-5">
    <div class="card">
        <div class="card-header border-0 pt-6">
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
            <div id="assessment-months" class="mb-5" hidden>
                <ul class="nav nav-tabs app-nav-tabs flex-wrap" role="tablist" aria-label="Bulan penilaian harian" id="assessment-month-tabs"></ul>
            </div>
            <div class="table-responsive" id="assessment-month-panel">
                <table class="table align-middle table-row-dashed gy-2 fs-8" id="dataindikatorunitsubmit_table" data-datatable="manual">
                    <thead>
                        <tr class="fw-bolder text-muted bg-light">
                            <th class="text-start ps-4 rounded-start">#</th>
                            <th>Periode penilaian</th>
                            <th class="text-center">Target</th>
                            <th class="text-center">Numerator</th>
                            <th class="text-center">Denominator</th>
                            <th>Achievement</th>
                            <th>Status Capaian</th>
                            <th>Status Pengisian</th>
                            <th>Reason</th>
                            <th>Follow-up Plan</th>
                            <th>Attachment</th>
                            <th class="text-end pe-4 rounded-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="fw-bold text-gray-600" id="resultdataindikatorunitsubmit"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
