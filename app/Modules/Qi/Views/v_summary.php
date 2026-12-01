<div class="quality-summary" data-summary-path="<?= esc(($summaryPath ?? 'qi/summary'), 'attr') ?>">
    <?php include APPPATH . 'Modules/Qi/Pageheader/summary.php'; ?>

    <div class="summary-overview mb-6">
        <div class="summary-primary">
            <span class="summary-eyebrow">KETERCAPAIAN TARGET</span>
            <div id="summary-average" class="summary-primary-value">—</div>
            <div class="summary-progress"><div id="summary-target-progress" style="width:0%"></div></div>
            <p class="mb-0 mt-4">Persentase penilaian sesuai frekuensi yang memenuhi target.</p>
            <a href="#summary-analysis" class="summary-primary-link mt-5">Lihat analisis <i class="bi bi-arrow-down-right ms-2"></i></a>
        </div>
        <div class="summary-metrics">
            <div class="summary-metric"><span class="summary-metric-icon bg-light-primary text-primary"><i class="bi bi-clipboard2-pulse"></i></span><div><div class="text-muted fs-7">Total indikator</div><div class="summary-metric-value" id="summary-total-indicators">0</div><span class="text-muted fs-8">Penugasan pada periode ini</span></div></div>
            <div class="summary-metric"><span class="summary-metric-icon"><i class="bi bi-check2-square"></i></span><div><div class="text-muted fs-7">Sudah dinilai</div><div class="summary-metric-value" id="summary-assessed-indicators">0</div><span class="text-muted fs-8">Memiliki data capaian</span></div></div>
            <div class="summary-metric"><span class="summary-metric-icon bg-light-info text-info"><i class="bi bi-globe2"></i></span><div><div class="text-muted fs-7">Indikator nasional</div><div class="summary-metric-value" id="summary-national-indicators">0</div><span class="text-muted fs-8">Penugasan indikator nasional</span></div></div>
            <div class="summary-metric"><span class="summary-metric-icon"><i class="bi bi-building"></i></span><div><div class="text-muted fs-7">Departemen tercakup</div><div class="summary-metric-value" id="summary-departments">0</div><span class="text-muted fs-8">Unit dengan indikator</span></div></div>
        </div>
    </div>

<div id="summary-types">
<div class="row row-cols-1 row-cols-md-2 row-cols-xxl-5 g-5 mb-6" id="summaryIndicatorTypes">
    <div class="col" data-indicator-type="1f513f16-d546-11f1-91d6-202b2018cf5a">
        <section class="card h-100 summary-type-card" aria-label="Indikator Global">
            <div class="card-body d-flex flex-column gap-5">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-globe2" aria-hidden="true"></i>
                    <h3 class="summary-type-title mb-0">Indikator Global</h3>
                </div>
                <div>
                    <p class="text-muted mb-2">Ketercapaian target</p>
                    <div class="summary-type-rate" data-type-average>—</div>
                </div>
                <div class="progress h-6px" data-type-progress role="progressbar" aria-label="Ketercapaian target Indikator Global" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" data-type-bar></div>
                </div>
                <dl class="d-flex justify-content-between gap-3 border-top pt-4 mb-0 mt-auto">
                    <div><dt class="text-muted fw-normal">Indikator</dt><dd class="fw-semibold mb-0" data-type-count>0</dd></div>
                    <div class="text-end"><dt class="text-muted fw-normal">Sudah dinilai</dt><dd class="fw-semibold mb-0" data-type-assessed>0</dd></div>
                </dl>
            </div>
        </section>
    </div>
    <div class="col" data-indicator-type="25ae8766-7384-11f1-a5e6-e0be037258a4">
        <section class="card h-100 summary-type-card" aria-label="Indikator Mutu Nasional">
            <div class="card-body d-flex flex-column gap-5">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-award" aria-hidden="true"></i>
                    <h3 class="summary-type-title mb-0">Indikator Mutu Nasional</h3>
                </div>
                <div>
                    <p class="text-muted mb-2">Ketercapaian target</p>
                    <div class="summary-type-rate" data-type-average>—</div>
                </div>
                <div class="progress h-6px" data-type-progress role="progressbar" aria-label="Ketercapaian target Indikator Mutu Nasional" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" data-type-bar></div>
                </div>
                <dl class="d-flex justify-content-between gap-3 border-top pt-4 mb-0 mt-auto">
                    <div><dt class="text-muted fw-normal">Indikator</dt><dd class="fw-semibold mb-0" data-type-count>0</dd></div>
                    <div class="text-end"><dt class="text-muted fw-normal">Sudah dinilai</dt><dd class="fw-semibold mb-0" data-type-assessed>0</dd></div>
                </dl>
            </div>
        </section>
    </div>
    <div class="col" data-indicator-type="25ae8926-7384-11f1-a5e6-e0be037258a4">
        <section class="card h-100 summary-type-card" aria-label="Indikator Prioritas Rumah Sakit">
            <div class="card-body d-flex flex-column gap-5">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-hospital" aria-hidden="true"></i>
                    <h3 class="summary-type-title mb-0">Indikator Prioritas Rumah Sakit</h3>
                </div>
                <div>
                    <p class="text-muted mb-2">Ketercapaian target</p>
                    <div class="summary-type-rate" data-type-average>—</div>
                </div>
                <div class="progress h-6px" data-type-progress role="progressbar" aria-label="Ketercapaian target Indikator Prioritas Rumah Sakit" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" data-type-bar></div>
                </div>
                <dl class="d-flex justify-content-between gap-3 border-top pt-4 mb-0 mt-auto">
                    <div><dt class="text-muted fw-normal">Indikator</dt><dd class="fw-semibold mb-0" data-type-count>0</dd></div>
                    <div class="text-end"><dt class="text-muted fw-normal">Sudah dinilai</dt><dd class="fw-semibold mb-0" data-type-assessed>0</dd></div>
                </dl>
            </div>
        </section>
    </div>
    <div class="col" data-indicator-type="25ae899b-7384-11f1-a5e6-e0be037258a4">
        <section class="card h-100 summary-type-card" aria-label="Indikator Mutu Departemen">
            <div class="card-body d-flex flex-column gap-5">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-diagram-3" aria-hidden="true"></i>
                    <h3 class="summary-type-title mb-0">Indikator Mutu Departemen</h3>
                </div>
                <div>
                    <p class="text-muted mb-2">Ketercapaian target</p>
                    <div class="summary-type-rate" data-type-average>—</div>
                </div>
                <div class="progress h-6px" data-type-progress role="progressbar" aria-label="Ketercapaian target Indikator Mutu Departemen" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" data-type-bar></div>
                </div>
                <dl class="d-flex justify-content-between gap-3 border-top pt-4 mb-0 mt-auto">
                    <div><dt class="text-muted fw-normal">Indikator</dt><dd class="fw-semibold mb-0" data-type-count>0</dd></div>
                    <div class="text-end"><dt class="text-muted fw-normal">Sudah dinilai</dt><dd class="fw-semibold mb-0" data-type-assessed>0</dd></div>
                </dl>
            </div>
        </section>
    </div>
    <div class="col" data-indicator-type="38505839-d546-11f1-91d6-202b2018cf5a">
        <section class="card h-100 summary-type-card" aria-label="Indikator Keselamatan Pasien">
            <div class="card-body d-flex flex-column gap-5">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-shield-check" aria-hidden="true"></i>
                    <h3 class="summary-type-title mb-0">Indikator Keselamatan Pasien</h3>
                </div>
                <div>
                    <p class="text-muted mb-2">Ketercapaian target</p>
                    <div class="summary-type-rate" data-type-average>—</div>
                </div>
                <div class="progress h-6px" data-type-progress role="progressbar" aria-label="Ketercapaian target Indikator Keselamatan Pasien" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" data-type-bar></div>
                </div>
                <dl class="d-flex justify-content-between gap-3 border-top pt-4 mb-0 mt-auto">
                    <div><dt class="text-muted fw-normal">Indikator</dt><dd class="fw-semibold mb-0" data-type-count>0</dd></div>
                    <div class="text-end"><dt class="text-muted fw-normal">Sudah dinilai</dt><dd class="fw-semibold mb-0" data-type-assessed>0</dd></div>
                </dl>
            </div>
        </section>
    </div>
</div>

</div>
    <a href="#summary-overdue-section" class="summary-attention mb-8">
        <span class="summary-attention-icon"><i class="bi bi-clock-history"></i></span>
        <span class="flex-grow-1"><strong class="d-block">Pengisian yang perlu ditindaklanjuti</strong><span class="summary-attention-caption" id="summary-overdue-caption">Memuat status pengisian periode terpilih—</span></span>
        <span class="summary-attention-count" id="summary-overdue-total">—</span><i class="bi bi-arrow-down"></i>
    </a>
    <nav id="summary-navigation" class="app-filter-card mb-8" aria-labelledby="summary-navigation-title">
        <div class="app-filter-heading">
            <h2 id="summary-navigation-title"><i class="bi bi-compass me-2" aria-hidden="true"></i>Navigasi ringkasan</h2>
            <p>Pilih bagian untuk meninjau jenis indikator, kinerja, keterlambatan, atau rincian departemen.</p>
        </div>
        <div class="app-filter-fields">
            <div class="app-filter-options" aria-label="Bagian ringkasan indikator">
                <a class="btn btn-sm app-filter-option" href="#summary-types"><i class="bi bi-grid me-2" aria-hidden="true"></i>Jenis indikator</a>
                <a class="btn btn-sm app-filter-option" href="#summary-analysis"><i class="bi bi-graph-up me-2" aria-hidden="true"></i>Analisis kinerja</a>
                <a class="btn btn-sm app-filter-option" href="#summary-overdue-section"><i class="bi bi-clock-history me-2" aria-hidden="true"></i>Keterlambatan</a>
                <a class="btn btn-sm app-filter-option" href="#summary-aggregates"><i class="bi bi-intersect me-2" aria-hidden="true"></i>Agregat indikator</a>
                <a class="btn btn-sm app-filter-option" href="#summary-detail"><i class="bi bi-table me-2" aria-hidden="true"></i>Detail departemen</a>
            </div>
        </div>
    </nav>

<?php if (empty($departmentSummary)): ?>
<section class="card app-table-card mb-8" aria-labelledby="summary-timeliness-title">
    <div class="card-header app-table-heading"><div>
        <h2 class="app-table-title" id="summary-timeliness-title">Kepatuhan ketepatan waktu unit</h2>
        <p class="app-table-description">Harian memakai toleransi H+1 sampai pukul 23.59 WIB. Frekuensi lainnya mengikuti batas penginputan organisasi. Kepatuhan dihitung setelah batasnya berakhir.</p>
    </div><div class="app-table-search"><input type="search" id="summary-timeliness-search" class="form-control form-control-solid" placeholder="Cari departemen…" aria-label="Cari departemen pada kepatuhan waktu"></div></div>
    <div class="card-body">
        <table id="summary-timeliness-table" class="table fs-8 gy-2 align-middle table-row-dashed" data-datatable="manual">
            <thead><tr><th>Departemen</th><th>Tepat waktu</th><th>Terlambat</th><th>Kepatuhan</th></tr></thead>
            <tbody id="summary-timeliness-rows"></tbody>
        </table>
    </div>
</section>

<?php endif; ?>
<div class="row g-5 mb-6" id="summary-analysis">
    <div class="col-12">
        <div class="card app-table-card h-100">
            <div class="card-header app-table-heading">
                <div class="min-w-0">
                    <h3 class="app-table-title">Tren ketercapaian target bulanan</h3>
                    <p class="app-table-description"><?= !empty($departmentSummary) ? 'Persentase penilaian yang memenuhi target per bulan untuk setiap indikator unit terpilih.' : 'Persentase penilaian yang memenuhi target, per bulan untuk indikator departemen dan nasional.' ?></p>
                </div>
            </div>
            <div class="card-body pt-0">
                <div id="summaryTrendChart"></div>
            </div>
        </div>
    </div>
</div>
<div class="row g-5 mb-6">
    <div class="col-12 col-lg-6">
        <div class="card app-table-card h-100">
            <div class="card-header app-table-heading">
                <div class="min-w-0">
                    <h3 class="app-table-title">Ketercapaian target per dimensi mutu</h3>
                    <p class="app-table-description">Ketercapaian target pada setiap dimensi dari penilaian yang sudah terisi.</p>
                </div>
            </div>
            <div class="card-body pt-0">
                <div id="summaryDimensionRadar"></div>
                <div id="summaryDimensionRadarEmpty" class="text-center text-muted py-8 d-none">Belum ada capaian terukur untuk dimensi mutu pada periode ini.</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card app-table-card h-100">
            <div class="card-header app-table-heading">
                <div class="min-w-0">
                    <h3 class="app-table-title">Peringkat ketercapaian target <?= !empty($departmentSummary) ? 'indikator' : 'departemen' ?></h3>
                    <p class="app-table-description" id="summaryDepartmentCaption">Persentase penilaian sesuai frekuensi yang memenuhi target</p>
                </div>
            </div>
            <div class="card-body pt-0">
                <div id="summaryDepartmentChart"></div>
                <?php if (!empty($departmentSummary)): ?>
                <div id="summary-ranking-footer" class="app-table-footer-manual d-none">
                    <div id="summary-ranking-info" class="dataTables_info" role="status"></div>
                    <nav aria-label="Halaman peringkat indikator"><ul id="summary-ranking-pages" class="pagination"></ul></nav>
                </div>
                <?php endif; ?>
                <div id="summaryDepartmentEmpty" class="text-center text-muted py-8 d-none"><i class="bi bi-bar-chart-line fs-2x d-block mb-2"></i>Belum ada data capaian departemen pada periode ini.</div>
            </div>
        </div>
    </div>
</div>

<div class="card app-table-card mb-8 summary-overdue-card" id="summary-overdue-section">
    <div class="card-header app-table-heading">
        <div>
            <h3 class="app-table-title"><?= !empty($departmentSummary) ? 'Status pengisian penilaian indikator' : 'Indikator melewati batas waktu' ?></h3>
            <p class="app-table-description">
                <?php if (!empty($departmentSummary)): ?>
                <span id="summary-overdue-count">0</span> indikator pada unit dan periode terpilih. Klik badge status untuk melihat periode yang sudah diisi, belum diisi, dan belum memasuki waktu penilaian.
                <?php else: ?>
                Periode terpilih · <span id="summary-overdue-count">0</span> indikator/departemen. Izin khusus yang masih berlaku tidak termasuk.
                <?php endif; ?>
            </p>
        </div>
        <div class="app-table-search"><input type="search" class="form-control form-control-solid w-250px" id="summary-overdue-search" placeholder="Cari indikator atau departemen" aria-label="Cari indikator terlambat"></div>
    </div>
    <div class="card-body pt-0"><div class="table-responsive">
        <table class="table align-middle table-row-dashed fs-8 gy-2" id="summary-overdue-table" data-datatable="manual">
            <thead><tr class="fw-semibold text-muted bg-light">
                <th class="ps-4 rounded-start">#</th><th>Departemen</th><th>Indikator</th><th>Jenis</th>
                <?php if (empty($departmentSummary)): ?><th class="text-center">Periode belum diisi</th><?php endif; ?><th class="text-end pe-4 rounded-end">Status</th>
            </tr></thead>
            <tbody class="fw-semibold text-gray-700" id="summary-overdue-rows"></tbody>
        </table>
    </div></div>
</div>

<section id="summary-aggregates" class="alert alert-info d-flex align-items-start gap-3 mb-5" aria-labelledby="summary-aggregate-title">
    <i class="bi bi-info-circle fs-2" aria-hidden="true"></i>
    <div>
        <h2 id="summary-aggregate-title" class="mb-1">Agregat indikator</h2>
        <p class="mb-0">Gabungan seluruh unit pada periode terpilih. Pilih jenis indikator, lalu buka rincian untuk melihat kontribusi setiap departemen.</p>
    </div>
</section>
<section class="app-filter-card mb-5" aria-labelledby="summary-aggregate-filter-title">
    <div class="app-filter-heading">
        <h2 id="summary-aggregate-filter-title"><i class="bi bi-funnel me-2" aria-hidden="true"></i>Filter jenis indikator</h2>
        <p>Pilih jenis indikator untuk melihat agregat seluruh departemen.</p>
    </div>
    <div class="app-filter-fields">
        <div class="app-filter-options summary-aggregate-tabs" role="group" aria-label="Jenis agregat indikator">
            <?php foreach ($indicatorTypes as $index => $type): ?>
            <button class="btn btn-sm app-filter-option" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                id="aggregate-<?= esc($type->jenis_indikator_id, 'attr') ?>-tab"
                data-type-id="<?= esc($type->jenis_indikator_id, 'attr') ?>"
                data-aggregate-key="<?= esc($type->jenis_indikator_id, 'attr') ?>"
                data-aggregate-target="#aggregate-<?= esc($type->jenis_indikator_id, 'attr') ?>-panel"
                type="button" aria-controls="aggregate-<?= esc($type->jenis_indikator_id, 'attr') ?>-panel"><?= esc($type->jenis) ?></button>
            <?php endforeach; ?>
        </div>
    </div>
    <div id="summary-aggregate-filter-status" class="app-filter-scope" role="status"><?= $indicatorTypes ? esc("Menampilkan agregat " . $indicatorTypes[0]->jenis . ".") : "Belum ada jenis indikator aktif." ?></div>
</section>
<div class="tab-content mb-8">
<?php foreach ($indicatorTypes as $aggregateIndex => $type):
    $aggregateKey = $type->jenis_indikator_id;
    $aggregateTitle = $type->jenis;
?>
<div class="tab-pane <?= $aggregateIndex === 0 ? 'show active' : '' ?>" id="aggregate-<?= esc($aggregateKey, 'attr') ?>-panel" role="tabpanel" aria-labelledby="aggregate-<?= esc($aggregateKey, 'attr') ?>-tab" tabindex="0">
<div class="card app-table-card mb-6">
    <div class="card-header app-table-heading">
        <div>
            <h3 class="app-table-title"><?= esc($aggregateTitle) ?> — Agregat</h3>
            <p class="app-table-description">Gabungan seluruh departemen pada periode terpilih. Jumlah departemen adalah jumlah unit unik; buka Lihat departemen untuk nama dan rinciannya.</p>
        </div>
        <div class="app-table-search"><input type="search" class="form-control form-control-solid w-250px" id="aggregate-<?= esc($aggregateKey, 'attr') ?>-search" placeholder="Cari indikator" aria-label="Cari <?= esc($aggregateTitle, 'attr') ?>"></div>
    </div>
    <div class="card-body pt-0"><div class="table-responsive">
        <table class="table align-middle table-row-dashed fs-8 gy-2" id="aggregate-<?= esc($aggregateKey, 'attr') ?>-table" data-datatable="manual">
            <thead><tr class="fw-semibold text-muted bg-light">
                <th class="ps-4 rounded-start">#</th><th>Indikator</th><th class="text-center">Jumlah departemen</th>
                <th class="text-center">Target</th><th class="text-center">Penilaian</th>
                <th class="text-center">Total numerator</th><th class="text-center">Total denominator</th>
                <th class="text-center">Capaian gabungan</th><th class="text-end">Ketercapaian target</th>
                <th class="text-end pe-4 rounded-end">Actions</th>
            </tr></thead>
            <tbody class="fw-semibold text-gray-700" id="aggregate-<?= esc($aggregateKey, 'attr') ?>-rows"></tbody>
        </table>
    </div></div>
</div>
</div>
<?php endforeach; ?>
</div>

<?php if (!empty($departmentSummary)): ?>
<section class="app-filter-card mb-5" aria-labelledby="summary-achievement-title">
    <div class="app-filter-heading"><h2 id="summary-achievement-title">Filter ketercapaian indikator</h2><p>Tampilkan indikator unit berdasarkan capaian terhadap target pada periode terpilih.</p></div>
    <div class="app-filter-fields"><div class="app-filter-options" role="group" aria-label="Ketercapaian indikator">
        <?php foreach (['' => 'Semua', 'yes' => 'Tercapai', 'no' => 'Tidak tercapai'] as $value => $label): ?>
        <button type="button" class="btn btn-sm app-filter-option" data-summary-achievement="<?= $value ?>" aria-pressed="<?= $value === '' ? 'true' : 'false' ?>"><?= $label ?></button>
        <?php endforeach; ?>
    </div></div>
    <div class="app-filter-scope">Indikator tanpa penilaian ditampilkan pada pilihan Semua.</div>
</section>
<?php endif; ?>
<div class="card app-table-card" id="summary-detail">
    <div class="card-header app-table-heading">
        <div><h3 class="app-table-title">Detail indikator per departemen</h3><p class="app-table-description">Capaian pengukuran dan kelengkapan pengisian setiap unit.</p></div>
        <div class="card-toolbar">
            <div class="d-flex align-items-center position-relative my-1">
                <i class="bi bi-search position-absolute ms-5 text-muted"></i>
                <input type="text" class="form-control form-control-solid w-250px ps-12" id="qualitySummarySearch" placeholder="Cari indikator atau departemen">
            </div>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-8 gy-2" id="qualitySummaryTable" data-datatable="manual">
                <thead>
                    <tr class="fw-semibold text-muted bg-light">
                        <th class="ps-4">#</th>
                        <th>Departemen</th>
                        <th>Indikator</th>
                        <th class="text-center">Target</th>
                        <th class="text-center">Satuan</th>
                        <th class="text-center">Periode terisi</th>
                        <th class="text-end pe-4">Rata-rata capaian</th>
                        <th class="text-center pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody id="qualitySummaryRows" class="fw-semibold text-gray-700"></tbody>
            </table>
        </div>
    </div>
</div>

</div>

<div class="modal fade" id="summary-overdue-detail-modal" tabindex="-1" aria-labelledby="summary-overdue-detail-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="summary-overdue-detail-title"><?= !empty($departmentSummary) ? 'Status seluruh periode penilaian' : 'Periode belum diisi' ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="bg-light rounded-3 p-5 mb-6">
                    <h3 id="summary-overdue-detail-indicator" class="fw-semibold mb-4"></h3>
                    <dl class="row g-4 mb-0">
                        <div class="col-md-6"><dt class="text-muted mb-1">Departemen</dt><dd class="mb-0 fw-semibold" id="summary-overdue-detail-department"></dd></div>
                        <div class="col-6 col-md-3"><dt class="text-muted mb-1">Frekuensi</dt><dd class="mb-0 fw-semibold" id="summary-overdue-detail-frequency"></dd></div>
                        <div class="col-6 col-md-3"><dt class="text-muted mb-1">Periode terlambat</dt><dd class="mb-0"><span class="badge badge-light-warning" id="summary-overdue-detail-count"></span></dd></div>
                    </dl>
                </div>
                <?php if (!empty($departmentSummary)): ?>
                <div class="d-flex flex-wrap gap-3 mb-5" aria-label="Keterangan status periode">
                    <span class="badge badge-light-success"><i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>Sudah diisi</span>
                    <span class="badge badge-light-danger"><i class="bi bi-x-circle-fill me-2" aria-hidden="true"></i>Belum diisi</span>
                    <span class="badge badge-light-warning"><i class="bi bi-clock-fill me-2" aria-hidden="true"></i>Belum waktu penilaian</span>
                </div>
                <?php endif; ?>
                <div id="summary-overdue-detail-periods" class="row g-4" aria-label="Rincian status periode penilaian"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-primary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="summary-compare-modal" tabindex="-1" aria-labelledby="summary-compare-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="summary-compare-title">Perbandingan capaian antarperiode</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p id="summary-compare-caption" class="fw-semibold"></p>
                <p class="text-muted">Rata-rata capaian indikator pada departemen yang sama, untuk seluruh periode pelaporan aktif dan selesai. Periode tanpa penilaian tampil kosong.</p>
                <div id="summary-compare-message" class="alert alert-info" role="status"></div>
                <div id="summary-compare-chart" hidden></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light-primary" data-bs-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>
