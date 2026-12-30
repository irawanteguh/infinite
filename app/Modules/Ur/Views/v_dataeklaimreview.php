<?php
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
        <div class="px-5 pb-4 text-muted fs-8" id="review-status-config"
            data-status-endpoint="<?= esc(site_url('ur/dataeklaim/reviewstatus'), 'attr') ?>"
            data-csrf-name="<?= esc(csrf_token(), 'attr') ?>" data-csrf-hash="<?= esc(csrf_hash(), 'attr') ?>">
            Hasil temuan diperbarui bersama flag tarif melalui <a href="<?= esc(site_url('ur/dataeklaim') . '#automated-flag', 'attr') ?>">Automated Flag</a> pada Data E-Klaim. Halaman ini membaca hasil tersimpan.
        </div>
    </section>
    <section class="card p-5 mb-5" aria-labelledby="review-category-info-title">
        <div class="mb-4">
            <h2 id="review-category-info-title"><i class="bi bi-info-circle me-2" aria-hidden="true"></i>Panduan kategori temuan</h2>
            <p>Parameter dan pemicu yang dipakai aplikasi untuk menyusun antrean. Satu episode dapat memiliki lebih dari satu kategori; buka Detail untuk melihat temuan yang cocok.</p>
        </div>
        <p class="text-muted mb-0" data-review-category-all<?= $filters['category'] !== '' ? ' hidden' : '' ?>>Semua kategori sedang dipilih. Pilih satu kategori untuk melihat parameter dan pemicu temuannya.</p>
        <div class="row g-3">
            <?php foreach ([
                'data' => [
                    'parameters' => 'Diagnosis (DIAGLIST) dan prosedur (PROCLIST).',
                    'triggers' => 'Diagnosis atau prosedur kosong setelah spasi dibersihkan. Prosedur kosong perlu dikonfirmasi sesuai tindakan yang benar-benar dilakukan.',
                ],
                'koding' => [
                    'parameters' => 'Diagnosis utama/sekunder, prosedur, jenis layanan, INA-CBG, dan jam ventilator.',
                    'triggers' => 'Contoh: diagnosis utama R00–R99; I10 sebagai utama dengan I67.8/I69.3 sebagai sekunder; tindakan 96.70/96.71/96.72 tanpa diagnosis J96 atau Z99.1. Untuk rawat inap, periksa 96.71 dengan jam ≥ 96, 96.72 dengan jam < 96, jam kosong/nol, atau kedua kode bersamaan. Pola lain mengikuti katalog Audit Koding.',
                ],
                'klinis' => [
                    'parameters' => 'Jenis layanan, diagnosis/prosedur, LOS, severity (SL), dan indikator ICU.',
                    'triggers' => 'Indikator ICU terisi selain 0 serta kecocokan katalog PPK 1/tumor. Pada rawat inap: LOS < 2 hari; severity I dengan LOS > 7 atau severity III dengan LOS < 4; pola DM E11.9 dengan ventilasi; pneumonia/infeksi napas J12–J18/J22; J22 dengan severity I; atau pola malnutrisi E40–E45 dengan LOS < 7.',
                ],
                'topup' => [
                    'parameters' => 'INA-CBG, layanan, diagnosis utama/sekunder, prosedur, IN_SP/IN_SR/IN_SI/IN_SD, dan data tambahan C2 sesuai aturan.',
                    'triggers' => 'Episode cocok dengan katalog top-up dan statusnya belum di-entry. Kategori ini menampilkan kandidat yang belum di-entry; pada antrean gabungan, status yang masih perlu diperiksa juga dapat muncul. Alteplase/kantong darah memeriksa C2; aturan implant tertentu memeriksa IN_SP dan IN_SR bersama.',
                ],
                'klaim' => [
                    'parameters' => 'SEP, kode provider sesi, status dan alasan verifikasi pada riwayat BAHV.',
                    'triggers' => 'Riwayat pada SEP yang sama berstatus PENDING/TIDAK LAYAK, atau alasan bernama Prosedur Berulang/Prosedur Slitlamp. Riwayat berasal dari provider akun dan tidak otomatis menyatakan kondisi episode saat ini.',
                ],
            ] as $key => $info): ?>
            <div class="col-12" data-review-category="<?= esc($key, 'attr') ?>"<?= $filters['category'] !== $key ? ' hidden' : '' ?>>
                <article class="border rounded bg-white p-4 h-100">
                    <h3 class="fs-6 mb-3"><span class="badge badge-light-<?= $tones[$key] ?>"><?= esc($categories[$key]) ?></span></h3>
                    <dl class="mb-0">
                        <dt class="fw-semibold mb-1">Parameter yang diperiksa</dt>
                        <dd class="mb-3 text-muted"><?= esc($info['parameters']) ?></dd>
                        <dt class="fw-semibold mb-1">Pemicu temuan</dt>
                        <dd class="mb-0"><?= esc($info['triggers']) ?></dd>
                    </dl>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="alert alert-info mt-4 mb-0" role="note">Temuan adalah penanda untuk peninjauan petugas, bukan keputusan akhir koding, klinis, atau pembayaran. Selisih dan flag tarif tersimpan ditampilkan sebagai informasi perbandingan; bukan pemicu lima kategori temuan ini.</div>
    </section>
    <section class="card ek-panel app-table-card" aria-labelledby="queue-title">
        <div class="app-table-heading">
            <div>
                <h2 id="queue-title" class="app-table-title">Antrean temuan</h2>
                <p class="app-table-description">Daftar episode yang memerlukan peninjauan. Buka Detail untuk melihat tarif, selisih, flag, dan temuan.</p>
            </div>
            <?php if ($rows): ?>
                <span class="badge badge-light-primary"><?= count($rows) ?><?= isset($total) ? ' dari ' . number_format($total, 0, ',', '.') : '' ?> episode ditampilkan</span>
            <?php endif; ?>
        </div>
        <?php if ($error !== ''): ?>
            <div class="ek-status is-error mb-0" role="alert"><i class="bi bi-exclamation-circle me-2" aria-hidden="true"></i><?= esc($error) ?></div>
        <?php elseif (!$rows): ?>
            <div class="ek-table-info mt-0" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i><div><?= !request()->isAJAX() ? 'Menyiapkan antrean review…' : ($next !== '' || $filters['after'] !== '' ? 'Tidak ada temuan pada bagian ini.' : 'Belum ada hasil temuan untuk filter ini. Jalankan Automated Flag pada Data E-Klaim jika data belum diperiksa atau telah berubah.') ?></div></div>
        <?php else: ?>
            <div class="table-responsive ek-datatable-scroll" tabindex="0" role="region" aria-label="Tabel antrean temuan">
                <table class="table table-row-dashed align-middle gy-2 mb-0 fs-8" data-datatable="manual">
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
                                <button type="button" class="btn btn-sm btn-light-primary ek-review-open"
                                    data-review-template="review-detail-<?= $index ?>"
                                    aria-haspopup="dialog" aria-controls="ek-review-modal">
                                    <i class="bi bi-eye" aria-hidden="true"></i> Detail · <?= count($row['findings']) ?> temuan
                                </button>
                                <template id="review-detail-<?= $index ?>">
                                    <div class="ek-detail my-2">
                                        <div class="d-flex flex-wrap gap-3 mb-4 text-muted fs-8"><span>Diperiksa: <?= $values($row['checked_at'] ?? null) ?></span><span>Versi: <?= $values(isset($row['rule_version']) ? substr($row['rule_version'], 0, 12) : null) ?></span></div>
                                        <section aria-label="Data pasien dan episode">
                                            <h3 class="ek-detail-heading fs-6"><i class="bi bi-person-vcard" aria-hidden="true"></i>Data pasien dan episode</h3>
                                            <dl class="row g-3 mb-0">
                                            <?php foreach (['nama_pasien' => 'Pasien', 'mrn' => 'No. RM', 'sep' => 'Nomor SEP', 'dpjp' => 'DPJP', 'admission_date' => 'Tanggal masuk', 'discharge_date' => 'Tanggal pulang', 'inacbg' => 'INA-CBG', 'sl' => 'Severity', 'los' => 'LOS (hari)', 'vent_hour' => 'Ventilator (jam)', 'icu_indikator' => 'Indikator ICU', 'icu_los' => 'LOS ICU (hari)'] as $field => $label): ?>
                                                <div class="ek-detail-field col-6 col-md-3"><dt><?= esc($label) ?></dt><dd><?= in_array($field, ['admission_date', 'discharge_date'], true) ? $date($row[$field]) : $values($row[$field]) ?></dd></div>
                                            <?php endforeach; ?>
                                            </dl>
                                        </section>
                                        <section class="border-top pt-5 mt-5" aria-label="Diagnosis dan prosedur">
                                            <h3 class="ek-detail-heading fs-6">Diagnosis dan prosedur</h3>
                                            <dl class="row g-3 mb-0">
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
                                        <ul class="list-unstyled row g-3 mb-0">
                                            <?php foreach ($row['findings'] as $finding): ?>
                                                <li class="col-12 col-lg-6">
                                                    <article class="ek-review-finding border rounded bg-white p-4 h-100">
                                                        <span class="badge badge-light-<?= $tones[$finding['category']] ?> align-self-start"><?= esc($categories[$finding['category']]) ?></span>
                                                        <h4 class="fs-6 fw-semibold mb-0"><?= esc($finding['title']) ?></h4>
                                                        <small class="text-muted">Aturan: <?= $values($finding['rule_code'] ?? null) ?></small>
                                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                                            <label class="fs-8" for="review-status-<?= esc($finding['finding_id'], 'attr') ?>">Status review</label>
                                                            <select class="form-select form-select-sm w-auto review-status-select" id="review-status-<?= esc($finding['finding_id'], 'attr') ?>" data-finding-id="<?= esc($finding['finding_id'], 'attr') ?>" data-saved-status="<?= esc($finding['review_status'], 'attr') ?>">
                                                                <?php foreach (\Modules\Ur\Models\ReviewFindingModel::STATUSES as $status => $label): ?>
                                                                <option value="<?= esc($status, 'attr') ?>"<?= $finding['review_status'] === $status ? ' selected' : '' ?>><?= esc($label) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <span class="review-status-message fs-8" role="status" aria-live="polite"></span>
                                                        </div>
                                                        <div class="border-top pt-3">
                                                            <span class="d-block fs-8 fw-semibold text-muted mb-1">Tindak lanjut</span>
                                                            <p class="mb-0"><?= nl2br(esc($finding['note'])) ?></p>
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
        <?php endif; ?>
        <?php if ($error === '' && ($filters['after'] !== '' || $next !== '')): ?>
            <nav class="ek-table-footer d-flex justify-content-end" aria-label="Halaman antrean">
                <?php if ($filters['after'] !== ''): ?>
                    <a class="btn btn-sm btn-light-primary" href="<?= esc($pageLink(''), 'attr') ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke awal</a>
                <?php endif; ?>
                <?php if ($next !== ''): ?>
                    <a rel="next" class="btn btn-sm btn-light-primary" href="<?= esc($pageLink($next), 'attr') ?>">Lanjutkan pemeriksaan <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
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
