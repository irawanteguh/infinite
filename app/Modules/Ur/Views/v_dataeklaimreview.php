<?php
$categoryParameters = \Modules\Ur\Config\ReviewGuidance::parameters();
$categoryGuides = [
                'data' => [
                    'parameters' => $categoryParameters['data'],
                    'triggers' => [
                        ['Data kosong', 'Diagnosis atau prosedur kosong setelah spasi dibersihkan.'],
                        ['Konfirmasi prosedur', 'Jika prosedur kosong, pastikan kembali tindakan yang benar-benar dilakukan.'],
                    ],
                ],
                'koding' => [
                    'parameters' => $categoryParameters['koding'],
                    'triggers' => [
                        ['Diagnosis utama', 'Kode R00–R99 sebagai diagnosis utama. Kelompok ini mencakup gejala, tanda, dan hasil pemeriksaan abnormal. Tinjau diagnosis akhir serta bukti pendukungnya untuk memastikan pemilihan diagnosis utama; penanda ini tidak otomatis berarti kode salah.'],
                        ['Kombinasi diagnosis', 'I10 sebagai diagnosis utama dengan I67.8 atau I69.3 sebagai diagnosis sekunder.'],
                        ['Ventilasi dan diagnosis', 'Tindakan 96.70, 96.71, atau 96.72 tanpa diagnosis J96 atau Z99.1.'],
                        ['Durasi ventilasi · rawat inap', 'Kode 96.71 dengan durasi ≥ 96 jam, atau kode 96.72 dengan durasi < 96 jam.'],
                        ['Kelengkapan ventilasi · rawat inap', 'Jam ventilator kosong/nol, atau kode 96.71 dan 96.72 tercatat bersamaan.'],
                        ['Aturan lainnya', 'Pola lain mengikuti katalog Audit Koding.'],
                    ],
                ],
                'klinis' => [
                    'parameters' => $categoryParameters['klinis'],
                    'triggers' => [
                        ['ICU dan katalog klinis', 'Indikator ICU terisi selain 0 serta kecocokan katalog PPK 1/tumor.'],
                        ['Lama rawat · rawat inap', 'LOS (lama rawat) < 2 hari.'],
                        ['Severity dan lama rawat · rawat inap', 'Severity I dengan LOS > 7 hari, atau severity III dengan LOS < 4 hari.'],
                        ['Diabetes · rawat inap', 'Pola DM E11.9 dengan ventilasi.'],
                        ['Infeksi pernapasan · rawat inap', 'Pneumonia/infeksi napas J12–J18 atau J22; termasuk J22 dengan severity I.'],
                        ['Disease-Related Malnutrition · rawat inap', 'Pola E40–E45 dengan LOS < 7 hari.'],
                    ],
                ],
                'topup' => [
                    'parameters' => $categoryParameters['topup'],
                    'triggers' => [
                        ['Kandidat top-up', 'Episode cocok dengan katalog top-up dan statusnya belum di-entry.'],
                        ['Antrean gabungan', 'Status yang masih perlu diperiksa juga dapat muncul pada antrean gabungan.'],
                        ['Alteplase / kantong darah', 'Pemeriksaan memakai data tambahan C2.'],
                        ['Implant tertentu', 'Pemeriksaan memakai IN_SP dan IN_SR bersama sesuai aturan.'],
                    ],
                ],
                'klaim' => [
                    'parameters' => $categoryParameters['klaim'],
                    'triggers' => [
                        ['Status verifikasi', 'Riwayat pada SEP yang sama berstatus PENDING atau TIDAK LAYAK.'],
                        ['Alasan verifikasi', 'Riwayat pada SEP yang sama memiliki alasan Prosedur Berulang atau Prosedur Slitlamp.'],
                        ['Batas interpretasi', 'Riwayat berasal dari provider akun dan tidak otomatis menyatakan kondisi episode saat ini.'],
                    ],
                ],
            ];

$reviewUrl = site_url('ur/dataeklaim/review');
$months = ['Semua bulan', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
    'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$services = ['' => 'Semua layanan', '1' => 'Rawat inap', '2' => 'Rawat jalan'];
$values = static fn($value) => $value === null || $value === '' ? '—' : esc((string) $value);
$amount = static fn($value) => is_numeric($value)
    ? esc(number_format((float) $value, 2, ',', '.')) : $values($value);
$flagBadge = static function ($value) use ($values) {
    $palette = ['Sama' => 'info', 'Lebih tinggi' => 'success', 'Lebih rendah' => 'danger'];
    return isset($palette[$value ?? ''])
        ? '<span class="badge badge-light-' . $palette[$value] . '">' . $values($value) . '</span>'
        : $values($value);
};
$date = static function ($value) use ($values) {
    if ($value === null || $value === '') return $values($value);
    $day = substr((string) $value, 0, 10);
    return $values(preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)
        ? implode('.', array_reverse(explode('-', $day))) : $day);
};
$pageLink = static fn($after) => $reviewUrl . '?' . http_build_query(array_replace($filters, ['after' => $after]));
$tones = ['data' => 'danger', 'koding' => 'warning', 'topup' => 'success', 'klinis' => 'info', 'klaim' => 'danger'];
?>
<div class="prem-page ur-dashboard ek-page ek-review">
    <section class="prem-card ur-filterbar app-filter-card" aria-labelledby="review-filter-title">
        <div class="app-filter-heading">
            <h2 id="review-filter-title"><i class="bi bi-funnel me-2" aria-hidden="true"></i>Filter review</h2>
        </div>
        <form id="review-filters" method="get" action="<?= esc($reviewUrl, 'attr') ?>" class="app-filter-fields">
            <?php foreach ([
                'year' => ['Tahun pulang', array_combine(range((int)date('Y'), 2014), range((int)date('Y'), 2014))],
                'month' => ['Bulan pulang', $months],
                'service' => ['Jenis layanan', $services],
                'category' => ['Kategori temuan', ['' => 'Semua kategori'] + $categories],
            ] as $field => [$label, $options]): ?>
                <div class="ur-filter">
                    <label for="review-<?= esc($field) ?>" class="form-label"><?= esc($label) ?></label>
                    <select class="form-select form-select-sm form-select-solid" data-control="select2" data-hide-search="true" id="review-<?= esc($field) ?>" name="<?= esc($field) ?>">
                        <?php foreach ($options as $key => $option): ?>
                            <option value="<?= esc((string) $key) ?>" <?= (string) $filters[$field] === (string) $key ? 'selected' : '' ?>><?= esc((string) $option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </form>
        <div id="review-status-config" hidden
            data-status-endpoint="<?= esc(site_url('ur/dataeklaim/reviewstatus'), 'attr') ?>"
            data-csrf-name="<?= esc(csrf_token(), 'attr') ?>" data-csrf-hash="<?= esc(csrf_hash(), 'attr') ?>">
        </div>
        <div class="px-5 pb-4 text-muted fs-8" id="ek-sync-status" role="status" aria-live="polite"></div>
    </section>
    <section class="card mb-5 accordion ek-trigger-accordion" aria-labelledby="review-category-info-title">
        <h2 class="accordion-header" id="review-category-info-title">
            <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse"
                data-bs-target="#review-category-guide" aria-expanded="false" aria-controls="review-category-guide">
                <i class="bi bi-info-circle me-2" aria-hidden="true"></i>Panduan kategori temuan
            </button>
        </h2>
        <div class="collapse" id="review-category-guide" aria-labelledby="review-category-info-title">
        <div class="p-5">
        <p class="text-muted mb-0" data-review-category-all<?= $filters['category'] !== '' ? ' hidden' : '' ?>>Semua kategori sedang dipilih. Pilih satu kategori untuk melihat parameter dan pemicu temuannya.</p>
        <div class="row g-3">
            <?php foreach ($categoryGuides as $key => $info): ?>
            <div class="col-12" data-review-category="<?= esc($key, 'attr') ?>"<?= $filters['category'] !== $key ? ' hidden' : '' ?>>
                <article class="border rounded bg-white p-4 h-100">
                    <h3 class="fs-6 mb-3"><span class="badge badge-light-<?= $tones[$key] ?>"><?= esc($categories[$key]) ?></span></h3>
                    <dl class="mb-0">
                        <dt class="fw-semibold mb-1">Parameter yang diperiksa</dt>
                        <dd class="mb-3 text-muted"><?= esc($info['parameters']) ?></dd>
                        <dt class="fw-semibold mb-1">Pemicu temuan</dt>
                        <dd class="mb-0">
                            <div class="accordion ek-trigger-accordion" id="review-triggers-<?= esc($key, 'attr') ?>">
                                <?php foreach ($info['triggers'] as $index => [$title, $description]): ?>
                                    <?php $triggerId = 'review-trigger-' . $key . '-' . $index; ?>
                                    <div class="accordion-item">
                                        <h4 class="accordion-header" id="<?= esc($triggerId, 'attr') ?>-heading">
                                            <button class="accordion-button collapsed fw-bold fs-7" type="button"
                                                data-bs-toggle="collapse" data-bs-target="#<?= esc($triggerId, 'attr') ?>"
                                                aria-expanded="false" aria-controls="<?= esc($triggerId, 'attr') ?>">
                                                <?= esc($title) ?>
                                            </button>
                                        </h4>
                                        <div id="<?= esc($triggerId, 'attr') ?>" class="accordion-collapse collapse"
                                            aria-labelledby="<?= esc($triggerId, 'attr') ?>-heading"
                                            data-bs-parent="#review-triggers-<?= esc($key, 'attr') ?>">
                                            <div class="accordion-body text-muted"><?= esc($description) ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </dd>
                        <?php $categoryGuidance = \Modules\Ur\Config\ReviewGuidance::category($key); ?>
                        <dt class="fw-semibold mt-4 mb-1">Alasan perlu ditinjau</dt>
                        <dd class="text-muted mb-3"><?= esc($categoryGuidance['reason']) ?></dd>
                        <dt class="fw-semibold mb-1">Tindak lanjut</dt>
                        <dd class="mb-0">
                            <ol class="ps-5 mb-0 text-muted">
                                <?php foreach ($categoryGuidance['actions'] as $action): ?>
                                    <li class="mb-2"><?= esc($action) ?></li>
                                <?php endforeach; ?>
                                <li>Catat hasil peninjauan sesuai prosedur kerja, lalu perbarui Status review.</li>
                            </ol>
                        </dd>
                    </dl>
                    <?php if ($key === 'koding'): ?>
                    <div class="accordion ek-trigger-accordion mt-4">
                        <div class="accordion-item">
                            <h4 class="accordion-header" id="review-coding-reference-heading">
                                <button class="accordion-button collapsed fw-bold fs-7" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#review-coding-references" aria-expanded="false" aria-controls="review-coding-references">Referensi katalog Audit Koding</button>
                            </h4>
                            <div class="accordion-collapse collapse" id="review-coding-references" aria-labelledby="review-coding-reference-heading"
                                data-endpoint="<?= esc(site_url('ur/dataeklaim/reviewreferences'), 'attr') ?>">
                                <div class="accordion-body">
                                    <p>Parameter dan rekomendasi dari katalog Audit Koding aplikasi. Kode yang dipisahkan titik koma adalah pilihan alternatif dalam parameter yang sama. Kecocokan pola tetap memerlukan peninjauan dokumentasi.</p>
                                    <form class="d-flex flex-wrap gap-2 mb-3" data-coding-search-form role="search">
                                        <label class="visually-hidden" for="review-coding-search">Cari kode, deskripsi, atau rekomendasi</label>
                                        <input class="form-control flex-grow-1 w-auto" id="review-coding-search" type="search" maxlength="200" placeholder="Cari kode, deskripsi, atau rekomendasi" disabled>
                                        <button class="btn btn-sm btn-light-primary" type="submit" disabled>Cari</button>
                                    </form>
                                    <p class="text-muted fs-8" data-coding-status role="status" aria-live="polite">Buka untuk memuat referensi.</p>
                                    <div class="accordion ek-trigger-accordion" data-coding-results></div>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" data-coding-pagination hidden>
                                        <button class="btn btn-sm btn-light-primary" type="button" data-coding-prev>Sebelumnya</button>
                                        <span class="text-muted fs-8" data-coding-page></span>
                                        <button class="btn btn-sm btn-light-primary" type="button" data-coding-next>Berikutnya</button>
                                    </div>
                                    <button class="btn btn-sm btn-light-primary" type="button" data-coding-retry hidden>Coba lagi</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="alert alert-info mt-4 mb-0" role="note">Temuan adalah penanda untuk peninjauan petugas, bukan keputusan akhir koding, klinis, atau pembayaran. Selisih dan flag tarif tersimpan ditampilkan sebagai informasi perbandingan; bukan pemicu lima kategori temuan ini.</div>
        </div>
        </div>
    </section>
    <section class="card ek-panel app-table-card" aria-labelledby="queue-title"
        data-records-total="<?= (int)($recordsTotal ?? 0) ?>" data-records-filtered="<?= (int)($recordsFiltered ?? 0) ?>">
        <div class="app-table-heading">
            <div>
                <h2 id="queue-title" class="app-table-title">Antrean temuan</h2>
                <p class="app-table-description">Seluruh episode yang sudah diperiksa sesuai filter, termasuk tanpa temuan pada Semua kategori. Buka Detail untuk melihat hasil pemeriksaan.</p>
            </div>
            <div class="app-table-search">
                <label class="visually-hidden" for="review-search">Cari antrean temuan</label>
                <input class="form-control form-control-solid" id="review-search" type="search" maxlength="200" placeholder="Cari SEP, pasien, No. RM, atau DPJP…" disabled>
            </div>
        </div>
        <?php if ($error !== ''): ?>
            <div class="ek-status is-error mb-0" role="alert"><i class="bi bi-exclamation-circle me-2" aria-hidden="true"></i><?= esc($error) ?></div>
        <?php endif; ?>
            <div class="table-responsive ek-datatable-scroll" tabindex="0" role="region" aria-label="Tabel antrean temuan">
                <table id="ek-review-table" class="table table-row-dashed align-middle gy-2 mb-0 fs-8" data-datatable="manual">
                    <thead>
                        <tr>
                            <th scope="col">SEP / Pasien</th>
                            <th scope="col">No. RM</th>
                            <th scope="col">Tanggal pulang</th>
                            <th scope="col">Layanan</th>
                            <th scope="col">DPJP</th>
                            <th scope="col">LOS (hari)</th>
                            <th scope="col">INA-CBG</th>
                            <th scope="col">Severity</th>
                            <th scope="col" class="text-end">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $index => $row): ?>
                        <tr>
                            <td class="ek-sep"><strong class="ek-patient"><?= esc($row['sep']) ?></strong><span class="ek-mrn"><?= $values($row['nama_pasien']) ?></span></td>
                            <td class="ek-rm"><?= $values($row['mrn']) ?></td>
                            <td class="ek-date"><?= $date($row['discharge_date']) ?></td>
                            <td>
                                <?php if (in_array((string) $row['ptd'], ['1', '2'], true)): ?>
                                    <span class="ek-service ek-service-<?= (string) $row['ptd'] === '1' ? 'inpatient' : 'outpatient' ?>"><?= esc($services[$row['ptd']]) ?></span>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td class="ek-dpjp"><?= $values($row['dpjp']) ?></td>
                            <td><?= $values($row['los']) ?></td>
                            <td>
                                <span class="text-nowrap"><?= $values($row['inacbg']) ?></span>
                            </td>
                            <td>
                                <?php if (trim((string) $row['sl']) !== ''): ?>
                                    <span class="badge badge-light-primary"><?= $values($row['sl']) ?></span>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-light-primary ek-review-open d-inline-flex align-items-center gap-2 text-nowrap"
                                    data-review-template="review-detail-<?= (int)($filters['start'] ?? 0) + $index ?>"
                                    aria-haspopup="dialog" aria-controls="ek-review-modal">
                                    <i class="bi bi-eye" aria-hidden="true"></i><span>Detail</span>
                                </button>
                                <template id="review-detail-<?= (int)($filters['start'] ?? 0) + $index ?>">
                                    <div class="ek-detail my-2">
                                        <div class="d-flex flex-wrap gap-3 mb-4 text-muted fs-8"><span>Diperiksa: <?= $values($row['checked_at'] ?? null) ?></span><span>Versi: <?= $values(isset($row['rule_version']) ? substr($row['rule_version'], 0, 12) : null) ?></span></div>
                                        <section aria-label="Data pasien dan episode">
                                            <h3 class="ek-detail-heading fs-6"><i class="bi bi-person-vcard" aria-hidden="true"></i>Data pasien dan episode</h3>
                                            <dl class="row g-3 mb-0 ek-review-episode-fields">
                                            <?php foreach (['nama_pasien' => 'Pasien', 'mrn' => 'No. RM', 'sep' => 'Nomor SEP', 'dpjp' => 'DPJP', 'admission_date' => 'Tanggal masuk', 'discharge_date' => 'Tanggal pulang', 'inacbg' => 'INA-CBG', 'sl' => 'Severity', 'los' => 'LOS (hari)', 'vent_hour' => 'Ventilator (jam)', 'icu_indikator' => 'Indikator ICU', 'icu_los' => 'LOS ICU (hari)'] as $field => $label): ?>
                                                <div class="ek-detail-field col-6 col-md-3"><dt><?= esc($label) ?></dt><dd><?= in_array($field, ['admission_date', 'discharge_date'], true) ? $date($row[$field]) : $values($row[$field]) ?></dd></div>
                                            <?php endforeach; ?>
                                            </dl>
                                        </section>
                                        <section class="border-top pt-5 mt-5" aria-label="Diagnosis dan prosedur">
                                            <h3 class="ek-detail-heading fs-6">Diagnosis dan prosedur</h3>
                                            <dl class="row g-3 mb-0 ek-review-code-fields">
                                                <?php foreach (['diaglist' => 'Diagnosis', 'proclist' => 'Prosedur'] as $field => $label): ?>
                                                <div class="ek-detail-field col-12 col-md-6"><dt><?= esc($label) ?></dt><dd><?= $values($row[$field]) ?></dd></div>
                                                <?php endforeach; ?>
                                            </dl>
                                        </section>
                                        <section class="ek-detail-tariffs" aria-label="Perbandingan tarif">
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                                                <div><h3 class="fs-6 fw-semibold mb-1">Perbandingan tarif</h3><p class="m-0 text-muted">Selisih dan flag berdasarkan hasil Automated Flag tersimpan.</p></div>
                                                <div class="ek-detail-rs"><span>Tarif RS</span><strong><?= $amount($row['tarif_rs']) ?></strong></div>
                                            </div>
                                            <div class="row g-3">
                                                <?php foreach (['inacbg' => ['INA-CBG', 'total_tarif'], 'idrg' => ['iDRG', 'idrg_total_tarif']] as $key => $tariff): ?>
                                                <div class="col-12 col-md-6"><div class="ek-detail-comparison h-100">
                                                    <h4 class="fs-6 fw-semibold mb-3"><?= $tariff[0] ?></h4>
                                                    <dl class="ek-detail-comparison-grid mb-0">
                                                        <div class="ek-detail-field"><dt>Tarif</dt><dd><?= $amount($row[$tariff[1]]) ?></dd></div>
                                                        <div class="ek-detail-field"><dt>Selisih terhadap Tarif RS</dt><dd><?= $amount($row['selisih_' . $key]) ?></dd></div>
                                                        <div class="ek-detail-field"><dt>Flag</dt><dd><?= $flagBadge($row['flag_' . $key]) ?></dd></div>
                                                    </dl>
                                                </div></div>
                                                <?php endforeach; ?>
                                            </div>
                                        </section>
                                        <section class="border-top pt-5 mt-5" aria-label="Temuan dan tindak lanjut">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                                            <h3 class="ek-detail-heading fs-6 mb-0"><i class="bi bi-clipboard-check" aria-hidden="true"></i>Temuan dan tindak lanjut</h3>
                                            <span class="badge badge-light-info"><?= count($row['findings']) ?> temuan</span>
                                        </div>
                                        <?php if (!$row['findings']): ?>
                                        <div class="alert alert-info mb-0" role="status">Tidak ada temuan pada hasil pemeriksaan tersimpan yang masih berlaku.</div>
                                        <?php endif; ?>
                                        <ul class="list-unstyled row g-3 mb-0">
                                            <?php foreach ($row['findings'] as $finding): ?>
                                                <?php $findingGuidance = \Modules\Ur\Config\ReviewGuidance::finding($finding); ?>
                                                <?php
                                                    $finding['title'] = \App\Libraries\DisplayTerms::label((string)$finding['title']);
                                                    $finding['note'] = \App\Libraries\DisplayTerms::label((string)$finding['note']);
                                                ?>
                                                <?php $isCatalogCoding = $finding['category'] === 'koding' && strpos((string)($finding['rule_code'] ?? ''), 'auditkoding.') === 0; ?>
                                                <li class="col-12 col-lg-6">
                                                    <article class="ek-review-finding border rounded bg-white p-4 h-100">
                                                        <span class="badge badge-light-<?= $tones[$finding['category']] ?> align-self-start"><?= esc($categories[$finding['category']]) ?></span>
                                                        <?php if (!$isCatalogCoding): ?>
                                                        <h4 class="fs-6 fw-semibold mb-0"><?= esc($finding['title']) ?></h4>
                                                        <?php endif; ?>
                                                        <div>
                                                            <span class="d-block fs-8 fw-semibold text-muted mb-1">Parameter yang diperiksa</span>
                                                            <p class="mb-0"><?= esc($categoryGuides[$finding['category']]['parameters']) ?></p>
                                                        </div>
                                                        <div class="accordion ek-trigger-accordion">
                                                            <div class="accordion-item">
                                                                <h5 class="accordion-header" id="finding-reason-heading-<?= esc($finding['finding_id'], 'attr') ?>">
                                                                    <button class="accordion-button collapsed fw-bold fs-7" type="button" data-bs-toggle="collapse"
                                                                        data-bs-target="#finding-reason-<?= esc($finding['finding_id'], 'attr') ?>"
                                                                        aria-expanded="false" aria-controls="finding-reason-<?= esc($finding['finding_id'], 'attr') ?>">Alasan perlu ditinjau</button>
                                                                </h5>
                                                                <div class="accordion-collapse collapse" id="finding-reason-<?= esc($finding['finding_id'], 'attr') ?>"
                                                                    aria-labelledby="finding-reason-heading-<?= esc($finding['finding_id'], 'attr') ?>">
                                                                    <div class="accordion-body">
                                                                        <ol class="mb-0 ps-5">
                                                                            <li><?= nl2br(esc($isCatalogCoding
                                                                                ? (trim((string)$finding['note']) !== '' ? $finding['note'] : 'Rekomendasi belum dicantumkan pada hasil pemeriksaan tersimpan.')
                                                                                : $findingGuidance['reason'])) ?></li>
                                                                        </ol>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <?php if ($finding['category'] === 'topup'): ?>
                                                        <div>
                                                            <span class="d-block fs-8 fw-semibold text-muted mb-1">Status entry saat pemeriksaan</span>
                                                            <p class="mb-0"><?= $values($finding['entry_status'] ?? null) ?></p>
                                                        </div>
                                                        <?php endif; ?>
                                                        <div class="border-top pt-3">
                                                            <?php if (!$isCatalogCoding): ?>
                                                            <span class="d-block fs-8 fw-semibold text-muted mb-1">Catatan hasil pemeriksaan</span>
                                                            <p class="mb-0"><?= nl2br(esc($finding['note'])) ?></p>
                                                            <?php endif; ?>
                                                            <div class="accordion ek-trigger-accordion mt-3">
                                                                <div class="accordion-item">
                                                                    <h5 class="accordion-header" id="finding-actions-heading-<?= esc($finding['finding_id'], 'attr') ?>">
                                                                        <button class="accordion-button collapsed fw-bold fs-7" type="button" data-bs-toggle="collapse"
                                                                            data-bs-target="#finding-actions-<?= esc($finding['finding_id'], 'attr') ?>"
                                                                            aria-expanded="false" aria-controls="finding-actions-<?= esc($finding['finding_id'], 'attr') ?>">Tindak lanjut</button>
                                                                    </h5>
                                                                    <div class="accordion-collapse collapse" id="finding-actions-<?= esc($finding['finding_id'], 'attr') ?>"
                                                                        aria-labelledby="finding-actions-heading-<?= esc($finding['finding_id'], 'attr') ?>">
                                                                        <div class="accordion-body">
                                                                            <ol class="mb-0 ps-5">
                                                                                <?php if ($isCatalogCoding): ?>
                                                                                    <li class="mb-2"><?= nl2br(esc($finding['title'])) ?></li>
                                                                                <?php endif; ?>
                                                                                <?php foreach ($findingGuidance['actions'] as $action): ?>
                                                                                    <li class="mb-2"><?= esc($action) ?></li>
                                                                                <?php endforeach; ?>
                                                                            </ol>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex flex-wrap align-items-center gap-2 border-top pt-3">
                                                            <label class="fs-8" for="review-status-<?= esc($finding['finding_id'], 'attr') ?>">Status review</label>
                                                            <select class="form-select form-select-sm w-auto review-status-select" data-control="select2" data-hide-search="true" data-dropdown-parent="#ek-review-modal" id="review-status-<?= esc($finding['finding_id'], 'attr') ?>" data-finding-id="<?= esc($finding['finding_id'], 'attr') ?>" data-saved-status="<?= esc($finding['review_status'], 'attr') ?>">
                                                                <?php foreach (\Modules\Ur\Models\ReviewFindingModel::STATUSES as $status => $label): ?>
                                                                <option value="<?= esc($status, 'attr') ?>"<?= $finding['review_status'] === $status ? ' selected' : '' ?>><?= esc($label) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <span class="review-status-message fs-8" role="status" aria-live="polite"></span>
                                                        </div>
                                                    </article>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                        </section>
                                        <?php if (!empty($history[$row['sep']])): ?>
                                            <h3 class="ek-detail-heading fs-6 mt-4"><i class="bi bi-clock-history" aria-hidden="true"></i>Riwayat BAHV</h3>
                                            <ul class="mb-0">
                                                <?php foreach ($history[$row['sep']] as $entry): ?>
                                                    <li><?= $values(substr((string) $entry['verified_at'], 0, 10)) ?> · <?= $values($entry['status']) ?> · <?= $values($entry['reason']) ?>
                                                        <?php if (trim((string) $entry['verification_note']) !== ''): ?>
                                                            <div class="text-muted"><?= $values($entry['verification_note']) ?></div>
                                                        <?php endif; ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                </template>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
    </section>
</div>

<div class="modal fade" id="ek-review-modal" tabindex="-1" aria-labelledby="ek-review-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ek-review-modal-title">Detail Review E-Klaim</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup detail"></button>
            </div>
            <div class="modal-body"></div>
            <div class="modal-footer"><button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>
