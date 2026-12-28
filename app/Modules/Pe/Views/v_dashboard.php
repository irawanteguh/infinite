<?php
$dashboardPaths = ['SKM' => 'pe/dashboard', 'PREM' => 'pe/dashboard', 'PROM' => 'pe/dashboard'];
$dashboardPath = $dashboardPaths[$dashboardType];
$isSkm = $dashboardType === 'SKM';
$isPrem = $dashboardType === 'PREM';
$isProm = $dashboardType === 'PROM';
$phases = $isPrem ? ['PREM' => 'PREM'] : ['T0' => 'PROM PRE / T0', 'T1' => 'PROM POST / T1'];
$number = static fn($value, $decimals = 1) => $value === null ? '—' : number_format($value, $decimals, ',', '.');
$services = ['RJ' => 'Rawat Jalan', 'RI' => 'Rawat Inap', 'IGD' => 'IGD', 'OTHER' => 'Belum tercatat'];
$months = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
$multipleYears = substr($filters['start'], 0, 4) !== substr($filters['end'], 0, 4);
$chart = $data ? [
    'labels' => array_map(static fn($month) => $months[substr($month, 5, 2)] . ($multipleYears ? ' ' . substr($month, 0, 4) : ''), array_keys($data['monthly'])),
    'series' => array_map(static fn($phase, $label) => ['name' => $label, 'data' => array_map(static fn($count) => $count ?: null, array_column($data['monthly'], $phase))], array_keys($phases), array_values($phases)),
    'scoreSeries' => array_map(static fn($phase, $label) => ['name' => $label, 'data' => array_column($data['monthlyAverages'], $phase)], array_keys($phases), array_values($phases)),
    'type' => $dashboardType,
    'skm' => $isSkm ? [
        'labels' => ['IGD', 'Rawat Inap', 'Rawat Jalan'],
        'counts' => array_column(array_values($data['skm']['services']), 'count'),
        'months' => array_keys($data['skm']['monthly']),
        'series' => array_map(static fn($code, $label) => ['name' => $label, 'data' => array_column($data['skm']['monthly'], $code)], ['IGD', 'RI', 'RJ'], ['IGD', 'Rawat Inap', 'Rawat Jalan']),
    ] : null,
    'services' => array_values($data['services']),
    'serviceLabels' => array_values($services),
] : null;
?>
<main class="prem-page pe-dashboard">
    <div class="prem-container prem-main">
        <?php include APPPATH . 'Modules/Pe/Pageheader/dashboard.php'; ?>

        <nav aria-label="Dashboard Patient Experience">
            <ul class="nav nav-tabs app-nav-tabs flex-wrap mb-5">
                <?php foreach ($dashboardPaths as $type => $path): ?>
                    <li class="nav-item"><a class="nav-link<?= $type === $dashboardType ? ' active' : '' ?>" <?= $type === $dashboardType ? 'aria-current="page"' : '' ?> href="<?= esc(site_url($path) . '?' . http_build_query(['type' => $type] + array_intersect_key($filters, ['start' => true, 'end' => true])), 'attr') ?>"><?= esc($type) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <section class="prem-card pe-filter-card app-filter-card" aria-label="Filter dan laporan">
        <div class="app-filter-heading"><h2><i class="bi bi-funnel me-2" aria-hidden="true"></i>Filter dashboard</h2><p>Perubahan tanggal langsung memperbarui periode untuk semua instrumen.</p></div>
        <form method="get" action="<?= esc(site_url($dashboardPath), 'attr') ?>" class="pe-filter app-filter-fields" data-auto-filter="<?= esc($dashboardType, 'attr') ?>">
            <input type="hidden" name="type" value="<?= esc($dashboardType, 'attr') ?>">
            <div><label class="form-label" for="pe-start">Tanggal mulai</label><div class="pe-date-control"><i class="bi bi-calendar3" aria-hidden="true"></i><input class="form-control form-control-solid" id="pe-start" type="date" name="start" value="<?= esc($filters['start'], 'attr') ?>" required></div></div>
            <div><label class="form-label" for="pe-end">Tanggal akhir</label><div class="pe-date-control"><i class="bi bi-calendar3" aria-hidden="true"></i><input class="form-control form-control-solid" id="pe-end" type="date" name="end" value="<?= esc($filters['end'], 'attr') ?>" required></div></div>
            <?php if (!$isSkm): ?>
                <input type="hidden" name="service" value="<?= esc($filters['service'], 'attr') ?>">
            <?php endif; ?>
            <div class="pe-filter-actions">
                <a href="<?= esc(site_url($dashboardPath) . '?' . http_build_query(['type' => $dashboardType]), 'attr') ?>" class="pe-reset" aria-label="Reset filter" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
        <p id="pe-filter-date-error" class="alert alert-warning mx-5 d-none" role="alert"></p>

        <details class="pe-reports-toggle"><summary><span><i class="bi bi-file-earmark-text"></i> Laporan PDF</span><span class="pe-reports-toggle-label"><span class="pe-reports-show">Tampilkan laporan</span><span class="pe-reports-hide">Sembunyikan laporan</span><i class="bi bi-chevron-down"></i></span></summary><div class="pe-report-grid">
            <?php if (!$isSkm): ?>
            <form method="get" action="<?= esc(site_url('pe/dashboard/annualreport'), 'attr') ?>" target="_blank" class="pe-report-form">
                <div class="pe-report-heading"><span class="pe-report-icon"><i class="bi bi-file-earmark-bar-graph"></i></span><div><h3>Laporan tahunan PE</h3><p>Ringkasan Patient Experience seluruh layanan dan instrumen.</p></div></div>
                <div class="pe-report-fields"><div><label for="pe-report-year" class="form-label">Tahun laporan</label><input id="pe-report-year" type="number" name="year" min="2000" max="<?= date('Y') ?>" value="<?= date('Y') ?>" class="form-control form-control-solid" required></div></div>
                <div class="pe-report-actions"><button type="submit" class="btn pe-report-button"><i class="bi bi-file-earmark-pdf"></i> Laporan tahunan PDF</button></div>
            </form>
            <?php else: ?>
            <form method="get" action="<?= esc(site_url('pe/dashboard/skmreport'), 'attr') ?>" target="_blank" class="pe-report-form pe-skm-report-form">
                <div class="pe-report-heading"><span class="pe-report-icon"><i class="bi bi-clipboard-data"></i></span><div><h3>Laporan SKM</h3><p>Seluruh layanan SKM. Pilih bulan untuk laporan per bulan.</p></div></div>
                <div class="pe-report-fields">
                    <div><label for="pe-skm-year" class="form-label">Tahun laporan</label><input id="pe-skm-year" type="number" name="year" min="2000" max="<?= date('Y') ?>" value="<?= date('Y') ?>" class="form-control form-control-solid" required></div>
                    <div><label for="pe-skm-month" class="form-label">Bulan</label><select id="pe-skm-month" name="month" class="form-select form-select-solid" data-control="select2"><?php foreach ($months as $value => $label): ?><option value="<?= $value ?>"<?= (string) $value === date('m') ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="pe-report-actions"><button type="submit" name="period" value="year" class="btn pe-report-button"><i class="bi bi-file-earmark-pdf"></i> Per tahun</button><button type="submit" name="period" value="month" class="btn pe-report-button"><i class="bi bi-file-earmark-pdf"></i> Per bulan</button></div>
            </form>
            <?php endif; ?>
        </div></details>
        </section>

        <?php if (!$isSkm): ?>
            <nav class="mt-5 mb-5" aria-label="Jenis pelayanan <?= esc($dashboardType, 'attr') ?>">
                <ul class="nav nav-tabs app-nav-tabs flex-wrap">
                    <?php foreach (['' => 'Semua pelayanan', 'IGD' => 'IGD', 'RJ' => 'Rawat Jalan (RJ)', 'RI' => 'Rawat Inap (RI)'] as $code => $label): ?>
                        <li class="nav-item"><a class="nav-link<?= $filters['service'] === $code ? ' active' : '' ?>" <?= $filters['service'] === $code ? 'aria-current="page"' : '' ?> href="<?= esc(site_url($dashboardPath) . '?' . http_build_query(['type' => $dashboardType, 'start' => $filters['start'], 'end' => $filters['end'], 'service' => $code]), 'attr') ?>"><?= esc($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger mt-6" role="alert"><?= esc($error) ?></div>
        <?php elseif ($data): ?>

            <?php if ($isPrem): ?>
                <?php include APPPATH . 'Modules/Pe/Views/v_dashboard_prem_feedback.php'; ?>
            <?php endif; ?>

            <?php if ($isProm): ?>
                <?php include APPPATH . 'Modules/Pe/Views/v_dashboard_prom_floors.php'; ?>
            <?php elseif (in_array($filters['service'], ['', 'RI'], true)): ?>
                <?php include APPPATH . 'Modules/Pe/Views/v_dashboard_floors.php'; ?>
            <?php endif; ?>

            <?php if (!$isSkm && $filters['service'] === ''): ?>
                <section class="prem-card pe-panel mb-6" aria-labelledby="pe-<?= strtolower($dashboardType) ?>-services-title">
                    <div class="pe-panel-heading"><div><h2 id="pe-<?= strtolower($dashboardType) ?>-services-title"><?= esc($dashboardType) ?> menurut jenis pelayanan</h2><p><?= $isPrem ? 'Jumlah respons dan rerata pengalaman per layanan pada periode terpilih. Setiap respons yang dinilai berbobot sama.' : 'Jumlah pengisian dan rerata perubahan skor dari pasangan PRE–POST valid per layanan.' ?></p></div></div>
                    <div class="pe-skm-cards">
                        <?php foreach (['IGD', 'RJ', 'RI'] as $code): ?>
                            <article class="pe-skm-service">
                                <h3><?= esc($services[$code]) ?></h3>
                                <?php if ($isPrem): ?>
                                    <strong><?= $number($data['premServiceAverages'][$code], 2) ?><small> / 5</small></strong>
                                    <p><?= $number($data['services'][$code], 0) ?> respons</p>
                                <?php else: $change = $data['promServiceChanges'][$code]; ?>
                                    <strong><?= ($change['delta'] > 0 ? '+' : '') . $number($change['delta'], 2) ?><small> poin</small></strong>
                                    <p><?= $number($data['services'][$code], 0) ?> respons <span>· <?= $number($change['pairs'], 0) ?> pasangan PRE–POST</span></p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($isSkm): ?>
            <section class="prem-card pe-panel pe-skm-overview mb-6" aria-label="Analitik SKM per pelayanan">
                <div class="pe-panel-heading"><div><span class="prem-eyebrow">SURVEI KEPUASAN MASYARAKAT</span><h2>SKM menurut jenis pelayanan</h2><p>Perbandingan IGD, Rawat Inap, dan Rawat Jalan sesuai periode serta filter aktif.</p></div></div>
                <div class="pe-skm-cards">
                    <?php foreach ($data['skm']['services'] as $code => $item): ?>
                    <article class="pe-skm-service"><h3><?= esc($services[$code]) ?></h3><strong><?= $number($item['average'], 2) ?><small> / 4</small></strong><p><?= $number($item['count'], 0) ?> respons <span>· <?= $number($item['scoredCount'], 0) ?> dinilai pada skala 4</span></p></article>
                    <?php endforeach; ?>
                </div>
                <div class="pe-skm-charts">
                    <div><h3>Jumlah respons per pelayanan</h3><div id="pe-skm-count-chart" class="pe-chart" role="img" aria-label="Grafik jumlah respons SKM IGD, Rawat Inap dan Rawat Jalan"></div></div>
                    <div><h3>Tren rerata SKM bulanan</h3><div id="pe-skm-score-chart" class="pe-chart" role="img" aria-label="Grafik tren rerata SKM bulanan untuk tiga pelayanan"></div></div>
                </div>
                <p class="pe-method">Rerata dihitung dari rerata tiap respons SKM skala 1–4, dengan bobot yang sama per respons. Bulan tanpa jawaban tidak diberi nilai. Jumlah respons mencakup seluruh skala SKM; data tidak dicampur dengan PREM/PROM.</p>
            </section>
            <section class="prem-card pe-panel mb-6" aria-label="Distribusi penilaian SKM">
                <div class="pe-panel-heading"><div><span class="prem-eyebrow">HASIL PENILAIAN SKM</span><h2>Distribusi penilaian SKM</h2><p>Penilaian per unsur dan komposisi kumulatif seluruh jawaban SKM sesuai filter aktif.</p></div></div>
                <div class="row g-5 pe-skm-distribution-grid">
                <div class="col-12 col-lg-6 d-flex flex-column"><div class="pe-skm-distribution-panel"><div class="pe-panel-heading"><div><h3>Penilaian per unsur kuesioner</h3><p>Distribusi pilihan jawaban untuk unsur kuesioner yang dipilih.</p></div></div>
                <?php if ($data['skm']['questionDistributions']): ?>
                <div class="pe-distribution-select"><label for="pe-distribution-question" class="form-label">Unsur kuesioner</label><select id="pe-distribution-question" class="form-select form-select-solid" data-control="select2"><?php foreach ($data['skm']['questionDistributions'] as $index => $item): ?><option value="<?= $index ?>"><?= esc($item['question']) ?></option><?php endforeach; ?></select></div>
                <?php foreach ($data['skm']['questionDistributions'] as $index => $item): ?>
                <div class="pe-question-distribution<?= $index ? ' d-none' : '' ?>" data-distribution-index="<?= $index ?>">
                    <div class="pe-domain-progress">
                    <?php foreach (array_reverse($item['options'], true) as $score => $label): $count = $item['counts'][$score]; $percent = $item['total'] ? $count / $item['total'] * 100 : 0; ?>
                        <div class="pe-domain-progress-item"><div class="pe-domain-progress-heading"><span><?= esc($label) ?></span><strong><?= $number($percent) ?>%</strong></div><div class="pe-dist-track" role="progressbar" aria-label="<?= esc($label) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $percent ?>"><span class="pe-score-<?= $score + 1 ?>" style="width:<?= $percent ?>%"></span></div><div class="pe-progress-description"><?= $number($count, 0) ?> jawaban</div></div>
                    <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php else: ?><div class="pe-panel-empty"><p>Belum ada jawaban SKM pada filter ini.</p></div><?php endif; ?>
                </div><div class="pe-skm-info d-flex align-items-center gap-3 rounded border p-4 mt-4" role="note"><i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i><p class="pe-method m-0">Label mengikuti pilihan jawaban master untuk setiap unsur. Pertanyaan dan pilihan yang sama digabungkan antar layanan sesuai filter aktif. Persentase dihitung dari jawaban unsur terpilih.</p></div></div>
                <div class="col-12 col-lg-6 d-flex flex-column"><div class="pe-skm-distribution-panel">
                    <div class="pe-panel-heading"><div><h3>Penilaian kumulatif berdasarkan skor</h3><p>Gabungan seluruh unsur kuesioner, sesuai filter aktif.</p></div></div>
                    <div class="pe-skm-cumulative-total"><strong><?= $number($data['skm']['answerCount'], 0) ?></strong><span>total jawaban SKM</span></div>
                    <?php if ($data['skm']['answerCount']): ?>
                    <div class="pe-domain-progress">
                        <?php foreach ([4, 3, 2, 1] as $score): $count = $data['skm']['distribution'][$score]; $percent = $count / $data['skm']['answerCount'] * 100; ?>
                        <div class="pe-domain-progress-item"><div class="pe-domain-progress-heading"><span>Skor <?= $score ?></span><strong><?= $number($percent) ?>%</strong></div><div class="pe-dist-track" role="progressbar" aria-label="Skor <?= $score ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $percent ?>"><span class="pe-score-<?= $score + 1 ?>" style="width:<?= $percent ?>%"></span></div><div class="pe-progress-description"><?= $number($count, 0) ?> jawaban</div></div>
                        <?php endforeach; ?>
                    </div>

                    <?php else: ?><div class="pe-panel-empty"><p>Belum ada jawaban SKM pada filter ini.</p></div><?php endif; ?>
                </div><div class="pe-skm-info d-flex align-items-center gap-3 rounded border p-4 mt-4" role="note"><i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i><p class="pe-method m-0">Dihitung dari seluruh jawaban skala 1–4, bukan jumlah responden. Makna pilihan jawaban mengikuti masing-masing unsur; skor lebih tinggi menunjukkan penilaian lebih baik.</p></div></div>
                </div>
            </section>
            <?php if (!empty($data['skm']['count'])): ?>
                <section class="prem-card pe-panel mb-6">
                    <div class="pe-panel-heading"><div><span class="prem-eyebrow">TRANSAKSI SKM · TERPISAH DARI PREM/PROM</span><h2>Survei Kepuasan Masyarakat</h2><p><?= $number($data['skm']['count'], 0) ?> respons SKM pada periode dan organisasi terpilih. Rerata dipisahkan berdasarkan instrumen dan skala.</p></div></div>
                    <div class="row g-4 pe-skm-tables">
                    <?php foreach ($data['skm']['groups'] as $skmGroup): ?>
                        <div class="col-12 col-lg-4"><article class="pe-skm-table-card">
                        <h3 class="pe-skm-table-title"><?= esc($skmGroup['name']) ?> <span class="pe-skm-table-summary">· <?= $skmGroup['count'] ?> respons · rerata <?= $number($skmGroup['average'], 2) ?> / <?= $skmGroup['scale'] ?></span></h3>
                        <?php if ($skmGroup['questions']): ?>
                        <div class="pe-domain-progress pe-skm-progress">
                            <?php foreach ($skmGroup['questions'] as $item):
                                $average = $item['average'] === null ? null : (float) $item['average'];
                                $achievementColor = $average === null ? 'bg-secondary' : ($average <= 2 ? 'pe-skm-achievement-low' : ($average <= 3 ? 'pe-skm-achievement-mid' : 'pe-skm-achievement-high'));
                                $width = $average === null || $skmGroup['scale'] <= 0 ? 0 : max(0, min(100, $average / $skmGroup['scale'] * 100));
                            ?>
                            <div class="pe-skm-progress-item">
                                <div class="pe-domain-progress-heading"><span><?= esc($item['question']) ?></span><strong><?= $number($average, 2) ?> / <?= $skmGroup['scale'] ?></strong></div>
                                <div class="pe-dist-track" role="img" aria-label="<?= esc($item['question'] . ': ' . $number($average, 2) . ' dari ' . $skmGroup['scale'], 'attr') ?>"><span class="<?= esc($achievementColor, 'attr') ?>" style="width:<?= $width ?>%"></span></div>
                                <div class="pe-progress-description"><?= $number($item['answer_count'], 0) ?> jawaban</div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?><div class="pe-panel-empty"><p>Belum ada jawaban pada filter ini.</p></div><?php endif; ?>
                        <div class="d-flex align-items-center gap-3 rounded border pe-skm-info p-4 m-4" role="note"><i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i><p class="pe-method mb-0">Rerata tiap unsur pada skala 1–<?= $skmGroup['scale'] ?>. Nilai lebih rendah menunjukkan unsur yang perlu ditinjau. Warna: teal muda ≤2, kuning >2–3, teal pekat >3–4.</p></div>
                        </article></div>
                    <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            <section class="prem-card pe-panel mb-6" aria-label="Informasi poli SKM Rawat Jalan">
                <div class="pe-panel-heading"><div><span class="prem-eyebrow">POLI RAWAT JALAN</span><h2>Sebaran responden menurut poli</h2><p><?= $number($data['skm']['outpatientCount'], 0) ?> pengisian SKM Rawat Jalan sesuai filter aktif.</p></div></div>
                <?php if ($data['skm']['clinics']): ?>
                <div class="table-responsive pe-clinic-table" tabindex="0" role="region" aria-label="Tabel sebaran poli, dapat digulir"><table class="table pe-table fs-8 gy-2"><thead><tr><th>Poli / layanan</th><th class="text-end">Respons</th><th class="text-end">Persentase</th><th class="pe-clinic-bar-column">Komposisi</th></tr></thead><tbody>
                    <?php foreach ($data['skm']['clinics'] as $clinic): $share = $clinic['count'] / $data['skm']['outpatientCount'] * 100; ?>
                    <tr><td><?= esc($clinic['name']) ?></td><td class="text-end"><?= $number($clinic['count'], 0) ?></td><td class="text-end"><?= $number($share) ?>%</td><td class="pe-clinic-bar-column"><div class="pe-profile-track" aria-hidden="true"><span style="width:<?= $share ?>%"></span></div></td></tr>
                    <?php endforeach; ?>
                </tbody></table></div>
                <?php else: ?><div class="pe-panel-empty"><p>Belum ada respons SKM Rawat Jalan pada filter ini.</p></div><?php endif; ?>
            </section>
            <section class="prem-card pe-panel mb-6" aria-label="Demografi responden SKM">
                <div class="pe-panel-heading"><div><span class="prem-eyebrow">PROFIL RESPONDEN SKM</span><h2>Demografi responden</h2><p>Komposisi dari <?= $number($data['skm']['profileCount'], 0) ?> pengisian SKM sesuai filter aktif.</p></div></div>
                <div class="row g-4 pe-demographics">
                    <?php foreach ($data['skm']['demographics'] as $demographic): ?>
                    <div class="col-12 col-md-6 col-xl-4"><article class="pe-demographic-card"><h3><?= esc($demographic['label']) ?></h3>
                        <?php if (!$demographic['total']): ?><p class="pe-demographic-empty">Belum ada data pada filter ini.</p><?php else: ?>
                        <ul class="pe-profile-list pe-domain-progress">
                        <?php foreach ($demographic['counts'] as $label => $count): if (!$count) continue; $share = $count / $demographic['total'] * 100; ?>
                            <li class="pe-domain-progress-item"><div class="pe-domain-progress-heading"><span><?= esc($label) ?></span><strong><?= $number($share) ?>%</strong></div><div class="pe-dist-track" role="progressbar" aria-label="<?= esc($label, 'attr') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $share ?>"><span style="width:<?= $share ?>%"></span></div><div class="pe-progress-description"><?= $number($count, 0) ?> jawaban</div></li>
                        <?php endforeach; ?>
                        </ul><?php endif; ?>
                    </article></div>
                    <?php endforeach; ?>
                </div>
                <div class="pe-skm-info d-flex align-items-center gap-3 rounded border mt-4" role="note"><i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i><p class="pe-method m-0">Dihitung per pengisian SKM, bukan orang unik, dan tidak dihitung ulang dari PREM lanjutan. Data kosong ditampilkan sebagai “Belum tercatat”. Kelas layanan hanya ditampilkan untuk Rawat Inap; IGD dan Rawat Jalan tidak termasuk dalam perhitungan kelas.</p></div>
            </section>
            <div class="row g-6 mb-6 pe-feedback-row">
                <div class="col-12 col-lg-6"><section class="prem-card pe-panel h-100" aria-label="Word cloud saran dan masukan">
                    <div class="pe-panel-heading"><div><span class="prem-eyebrow">ANALISIS SARAN DAN MASUKAN</span><h2>Word cloud</h2><p>Kata yang paling banyak muncul pada masukan SKM dan PREM sesuai filter aktif.</p></div></div>
                    <?php if ($data['feedback']['words']): $maxWord = max(array_column($data['feedback']['words'], 'count')); ?>
                    <div class="app-word-cloud" role="list" aria-label="Kata yang paling sering muncul pada masukan">
                        <?php foreach ($data['feedback']['words'] as $index => $word): ?>
                        <span role="listitem" class="app-cloud-word <?= ($word['sentiment'] ?? 'neutral') === 'negative' ? 'app-cloud-negative' : 'app-cloud-color-' . ($index % 4) ?>" style="font-size:<?= 13 + round(25 * sqrt($word['count'] / $maxWord)) ?>px" title="<?= esc($word['word'], 'attr') ?>"><?= esc($word['word']) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?><div class="pe-panel-empty"><p>Belum ada saran tertulis pada filter ini.</p></div><?php endif; ?>
                    <div class="pe-skm-info d-flex align-items-center gap-3 rounded border mt-4" role="note"><i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i><p class="pe-method m-0">Maksimal 50 kata. Ukuran kata menunjukkan jumlah masukan yang memuatnya; pengulangan kata dalam satu masukan dihitung sekali. Kata umum dan penanda dummy diabaikan.</p></div>
                </section></div>
                <div class="col-12 col-lg-6"><section class="prem-card pe-panel h-100" aria-label="Estimasi sentimen saran dan masukan">
                    <div class="pe-panel-heading"><div><span class="prem-eyebrow">ESTIMASI SENTIMEN OTOMATIS</span><h2>Sentimen saran dan masukan</h2><p><?= $number($data['feedback']['total'], 0) ?> masukan tertulis · SKM <?= $number($data['feedback']['sources']['SKM'], 0) ?> · PREM <?= $number($data['feedback']['sources']['PREM'], 0) ?></p></div></div>
                    <?php if ($data['feedback']['total']): ?>
                    <div class="pe-domain-progress">
                        <?php foreach (['positive' => 'Positif', 'neutral' => 'Netral / campuran', 'negative' => 'Negatif'] as $key => $label): $count = $data['feedback']['sentiments'][$key]; $share = $count / $data['feedback']['total'] * 100; ?>
                        <div class="pe-sentiment-item"><div class="pe-domain-progress-heading"><span><?= esc($label) ?></span><strong><?= $number($share) ?>%</strong></div><div class="pe-dist-track" role="progressbar" aria-label="<?= esc($label, 'attr') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $share ?>"><span class="pe-sentiment-<?= $key ?>" style="width:<?= $share ?>%"></span></div><div class="pe-progress-description"><?= $number($count, 0) ?> masukan</div></div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?><div class="pe-panel-empty"><p>Belum ada saran tertulis untuk dianalisis.</p></div><?php endif; ?>
                    <div class="pe-skm-info d-flex align-items-center gap-3 rounded border mt-4" role="note"><i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i><p class="pe-method m-0">Estimasi berbasis kata positif/negatif dan negasi sederhana Bahasa Indonesia. Netral/campuran mencakup kata yang belum dikenali atau skor berimbang. Hasil perlu ditinjau petugas, terutama untuk saran, konteks, dan sarkasme. Satu masukan dihitung sebagai satu analisis, bukan satu pasien unik.</p></div>
                </section></div>
            </div>
            <?php endif; ?>
            <?php if (!$isSkm): ?>
            <?php if (!$data['total']): ?>
                <section class="prem-card pe-empty"><span class="prem-hero-icon"><i class="bi bi-bar-chart"></i></span><h2>Belum ada respons <?= esc($dashboardType) ?> pada periode ini</h2><p>Ubah periode atau filter pelayanan dan instrumen untuk melihat data yang tersedia.</p><a href="<?= esc(site_url($dashboardPath) . '?' . http_build_query(['type' => $dashboardType]), 'attr') ?>" class="btn prem-btn-primary">Reset filter</a></section>
            <?php else: ?>
            <section class="pe-kpis pe-kpis-summary" aria-label="Ringkasan analitik">
                <article class="prem-card pe-kpi"><div class="pe-kpi-top"><span>Total respons</span><i class="bi bi-chat-square-text"></i></div><strong><?= $number($data['total'], 0) ?></strong><?php if ($isProm): ?><div class="pe-counts"><span>PRE <?= $data['counts']['T0'] ?></span><span>POST <?= $data['counts']['T1'] ?></span></div><?php endif; ?><p>Jumlah pengisian, bukan pasien unik</p></article>
                <?php if ($isPrem): ?>
                <article class="prem-card pe-kpi"><div class="pe-kpi-top"><span>Rerata pengalaman · PREM</span><i class="bi bi-star"></i></div><strong><?= $number($data['premAverage'], 2) ?><small> / 5</small></strong><div class="pe-kpi-meter"><span style="width:<?= (float) ($data['premAverage'] ?? 0) * 20 ?>%"></span></div><p>Dari <?= $data['counts']['PREM'] ?> respons PREM</p></article>
                <article class="prem-card pe-kpi"><div class="pe-kpi-top"><span>Jawaban positif · PREM</span><i class="bi bi-hand-thumbs-up"></i></div><strong><?= $number($data['positive']) ?><small><?= $data['positive'] === null ? '' : '%' ?></small></strong><span class="pe-kpi-tag">Setuju &amp; sangat setuju</span><p>Skor 4–5 dari <?= $number($data['answerCount'], 0) ?> jawaban</p></article>
                <?php else: ?>
                <article class="prem-card pe-kpi">
                    <div class="pe-kpi-top"><span>Ringkasan nilai PROM</span><i class="bi bi-bar-chart"></i></div>
                    <div class="pe-score-summary">
                        <div><span>PROM PRE</span><strong><?= $number($data['preAverage'], 2) ?><small> / 5</small></strong></div>
                        <div><span>PROM POST</span><strong><?= $number($data['postAverage'], 2) ?><small> / 5</small></strong></div>
                    </div>
                </article>
                <article class="prem-card pe-kpi pe-kpi-highlight"><div class="pe-kpi-top"><span>Perubahan kondisi · PROM</span><i class="bi bi-activity"></i></div><strong><?= $data['delta'] !== null && $data['delta'] > 0 ? '+' : '' ?><?= $number($data['delta'], 2) ?><small> poin</small></strong><span class="pe-kpi-tag"><?= $number($data['pairs'], 0) ?> pasangan PRE–POST</span><p>Rerata selisih POST dikurangi PRE</p></article>
                <?php endif; ?>
            </section>

            <section class="prem-card pe-panel mb-6">
                <div class="pe-panel-heading"><div><h2>Tren nilai bulanan</h2><p>Rerata skor <?= esc($dashboardType) ?> per bulan sesuai filter aktif.</p></div><span class="pe-panel-label">SKALA 1–5</span></div>
                <div id="pe-score-chart" class="pe-chart" role="img" aria-label="Grafik garis rerata skor <?= esc($dashboardType, 'attr') ?> per bulan"></div>
                <details class="pe-chart-table pe-monthly-responses">
                    <summary>Lihat nilai bulanan</summary>
                    <div class="table-responsive pe-monthly-scroll" tabindex="0" role="region" aria-label="Tabel rerata nilai bulanan">
                        <table class="table align-middle gy-2 pe-monthly-table fs-8" id="pe-monthly-score-table" data-datatable="manual">
                            <caption class="visually-hidden">Rerata skor <?= esc($dashboardType) ?> per bulan, skala 1–5, sesuai filter aktif</caption>
                            <thead><tr><th scope="col">Bulan</th><?php foreach ($phases as $label): ?><th scope="col" class="text-end"><?= esc($label) ?></th><?php endforeach; ?></tr></thead>
                            <tbody>
                            <?php foreach ($data['monthlyAverages'] as $month => $averages): ?>
                                <tr><th scope="row"><?= esc($months[substr($month, 5, 2)] . ' ' . substr($month, 0, 4)) ?></th><?php foreach ($phases as $phase => $label): ?><td class="text-end"><?= $number($averages[$phase], 2) ?></td><?php endforeach; ?></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
                <div class="pe-skm-info d-flex align-items-center gap-3 rounded border mt-4" role="note"><i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i><p class="pe-method m-0">Dihitung dari rerata tiap respons berdasarkan bulan pengisian dan filter aktif. Bulan tanpa jawaban tidak diberi nilai.<?php if ($isProm): ?> Nilai hanya mencakup pasangan PRE–POST valid dengan nomor rekam medis, instrumen, dan layanan yang sama. Setiap tahap mengikuti bulan pengisiannya.<?php endif; ?></p></div>
            </section>

            <div class="pe-main-grid">
                <section class="prem-card pe-panel">
                    <div class="pe-panel-heading"><div><h2>Tren respons bulanan</h2><p>Jumlah pengisian <?= esc($dashboardType) ?> per bulan sesuai filter aktif.</p></div><span class="pe-panel-label">RESPONS / BULAN</span></div>
                    <div id="pe-trend-chart" class="pe-chart" role="img" aria-label="Grafik tren jumlah respons <?= esc($dashboardType, 'attr') ?> per bulan"></div>
                    <details class="pe-chart-table pe-monthly-responses">
                        <summary>Lihat data bulanan</summary>
                        <div class="table-responsive pe-monthly-scroll" tabindex="0" role="region" aria-label="Tabel jumlah respons bulanan">
                            <table class="table align-middle gy-2 pe-monthly-table fs-8" id="pe-monthly-response-table" data-datatable="manual">
                                <caption class="visually-hidden">Jumlah respons <?= esc($dashboardType) ?> per bulan sesuai filter aktif</caption>
                                <thead><tr><th scope="col">Bulan</th><?php foreach ($phases as $label): ?><th scope="col" class="text-end"><?= esc($label) ?></th><?php endforeach; ?></tr></thead>
                                <tbody>
                                <?php foreach ($data['monthly'] as $month => $counts): ?>
                                    <tr><th scope="row"><?= esc($months[substr($month, 5, 2)] . ' ' . substr($month, 0, 4)) ?></th><?php foreach ($phases as $phase => $label): ?><td class="text-end"><?= $number($counts[$phase], 0) ?></td><?php endforeach; ?></tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                </section>
                <section class="prem-card pe-panel">
                    <div class="pe-panel-heading"><div><h2>Komposisi respons</h2><p>Jumlah dan persentase pengisian <?= esc($dashboardType) ?> menurut pelayanan.</p></div></div>
                    <div class="pe-service-layout"><div id="pe-service-chart" class="pe-donut" role="img" aria-label="Diagram komposisi respons berdasarkan jenis pelayanan"></div><div class="pe-service-legend"><?php $colorIndex = 0; foreach ($data['services'] as $service => $count): if (!$count && $service === 'OTHER') continue; ?><div><span class="pe-legend-name"><i class="pe-dot pe-dot-<?= $colorIndex++ ?>"></i><?= $services[$service] ?></span><strong><?= $number($count, 0) ?><small><?= $number($count / $data['total'] * 100) ?>%</small></strong></div><?php endforeach; ?></div></div>
                </section>
            </div>

            <?php if ($isPrem): ?>
            <div class="row g-6 mb-6">
                <div class="col-12 col-lg-4"><section class="prem-card pe-panel app-table-card h-100">
                    <div class="pe-panel-heading app-table-heading"><div><h2 class="app-table-title">Penilaian per domain PREM</h2><p class="app-table-description">Rerata skor jawaban setiap domain pada skala 1–5.</p></div></div>
                    <div class="pe-domain-progress">
                    <?php $premDomains = array_filter($data['domains'], static fn($domain) => $domain['type'] === 'PREM'); ?>
                    <?php foreach ($premDomains as $domain): $average = $domain['averages']['PREM']; ?>
                        <div class="pe-domain-progress-item">
                            <div class="pe-domain-progress-heading"><span><?= esc($domain['name']) ?></span><strong><?= $number($average, 2) ?> / 5</strong></div>
                            <div class="pe-dist-track" role="progressbar" aria-label="<?= esc($domain['name'], 'attr') ?>" aria-valuemin="0" aria-valuemax="5"<?= $average !== null ? ' aria-valuenow="' . esc((string) $average, 'attr') . '"' : '' ?>><span class="pe-score-5" style="width:<?= $average === null ? 0 : $average / 5 * 100 ?>%"></span></div>

                        </div>
                    <?php endforeach; ?>
                    <?php if (!$premDomains): ?><div class="pe-panel-empty"><p class="app-table-description">Belum ada penilaian domain PREM pada periode ini.</p></div><?php endif; ?>
                    </div>
                </section></div>
                <div class="col-12 col-lg-4"><section class="prem-card pe-panel app-table-card h-100">
                    <div class="pe-panel-heading app-table-heading"><div><span class="prem-eyebrow">HASIL PENILAIAN PREM</span><h2 class="app-table-title">Distribusi penilaian PREM</h2><p class="app-table-description">Jumlah jawaban per skor, bukan jumlah responden.</p></div></div>
                    <?php if ($data['answerCount']): ?>
                        <div class="pe-domain-progress">
                        <?php $labels = [5=>'Sangat setuju',4=>'Setuju',3=>'Ragu-ragu',2=>'Tidak setuju',1=>'Sangat tidak setuju']; foreach ($labels as $score => $label): $percent = $data['distribution'][$score] / $data['answerCount'] * 100; ?>
                            <div class="pe-domain-progress-item">
                                <div class="pe-domain-progress-heading"><span><?= esc($label) ?></span><strong><?= $number($percent) ?>%</strong></div>
                                <div class="pe-dist-track" role="progressbar" aria-label="<?= esc($label, 'attr') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $percent ?>"><span style="width:<?= $percent ?>%"></span></div>
                                <div class="pe-progress-description"><?= $number($data['distribution'][$score], 0) ?> jawaban</div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php else: ?><div class="pe-panel-empty"><p class="app-table-description">Belum ada jawaban PREM pada filter ini.</p></div><?php endif; ?>
                </section></div>
                <div class="col-12 col-lg-4"><section class="prem-card pe-panel app-table-card h-100">
                    <div class="pe-panel-heading app-table-heading"><div><h2 class="app-table-title">Area pengalaman yang perlu ditinjau</h2><p class="app-table-description">Lima pertanyaan PREM dengan rerata terendah pada periode terpilih.</p></div></div>
                    <div class="pe-domain-progress">
                    <?php foreach ($data['priorities'] as $item): ?>
                        <div class="pe-domain-progress-item">
                            <div class="pe-domain-progress-heading"><span><?= esc($item['question']) ?></span><strong><?= $number($item['average'], 2) ?> / 5</strong></div>
                            <div class="pe-dist-track" role="progressbar" aria-label="<?= esc($item['question'], 'attr') ?>" aria-valuemin="0" aria-valuemax="5" aria-valuenow="<?= $item['average'] ?>"><span style="width:<?= $item['average'] / 5 * 100 ?>%"></span></div>
                            <div class="pe-progress-description"><?= esc($item['domain']) ?> · <?= $number($item['count'], 0) ?> jawaban · Positif <?= $number($item['positive']) ?>%</div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$data['priorities']): ?><div class="pe-panel-empty"><p class="app-table-description">Belum ada jawaban PREM untuk menentukan area tinjauan.</p></div><?php endif; ?>
                    </div>
                </section></div>
            </div>

            <?php else: ?>
            <div class="mb-6"><section class="prem-card pe-panel pe-outcome">
                    <div class="pe-panel-heading"><div><span class="prem-eyebrow">HASIL PERAWATAN</span><h2>Perbandingan PROM</h2><p>Pasangan dengan instrumen, pelayanan, dan nomor rekam medis yang sama.</p></div></div>
                    <?php if ($data['pairs']): ?>
                        <div class="pe-pair-score"><div><span>PRE / T0</span><strong><?= $number($data['preAverage'], 2) ?></strong><small>Sebelum perawatan</small></div><i class="bi bi-arrow-right"></i><div><span>POST / T1</span><strong><?= $number($data['postAverage'], 2) ?></strong><small>Sesudah perawatan</small></div></div>
                        <div class="pe-improvement"><span class="pe-outcome-icon"><i class="bi bi-graph-up-arrow"></i></span><div><strong><?= $number($data['improvedPercent']) ?>% pasangan meningkat</strong><p><?= $data['improved'] ?> dari <?= $data['pairs'] ?> pasangan memiliki skor POST lebih tinggi.</p></div></div>
                    <?php else: ?><div class="pe-panel-empty"><i class="bi bi-link-45deg"></i><p>Belum ada pasangan PRE dan POST yang dapat dibandingkan pada filter ini.</p></div><?php endif; ?>
                    <div class="pe-skm-info d-flex align-items-center gap-3 rounded border mt-4" role="note"><i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i><p class="pe-method m-0">Satu pasangan per rekam medis, instrumen, dan pelayanan: PRE terakhir dengan POST pertama setelahnya, keduanya dalam periode terpilih. Skala 1–5; nilai lebih tinggi menunjukkan kondisi yang lebih baik.</p></div>
                </section></div>

            <div class="row g-6 pe-insight-row"><div class="col-12"><section class="prem-card pe-panel pe-domain-panel">
                <div class="pe-panel-heading"><div><span class="prem-eyebrow">TELUSURI LEBIH DALAM</span><h2>Penilaian per domain PROM</h2><p>Rerata skor jawaban menurut instrumen dan domain, skala 1–5.</p></div></div>
                <?php if ($data['domains']): ?>
                <div class="table-responsive pe-insight-scroll" tabindex="0" role="region" aria-label="Tabel penilaian domain, dapat digulir">
                    <table class="table pe-table pe-insight-table pe-domain-table align-middle gy-2 fs-8" id="pe-domain-table">
                        <caption class="visually-hidden">Rerata penilaian per domain dan instrumen pada skala 1–5</caption>
                        <colgroup><col style="width:55%"><col style="width:15%"><col style="width:15%"><col style="width:15%"></colgroup>
                        <thead><tr><th scope="col">Domain / instrumen</th><th scope="col" class="text-end">PROM PRE</th><th scope="col" class="text-end">PROM POST</th><th scope="col" class="text-end">Perubahan</th></tr></thead>
                        <tbody>
                        <?php foreach ($data['domains'] as $domain): ?>
                            <tr><td class="pe-insight-copy"><strong><?= esc($domain['name']) ?></strong><small><?= esc($domain['instrument']) ?></small></td><?php foreach ($phases as $phase => $label): ?><td class="text-end"><span class="<?= $domain['averages'][$phase] !== null ? 'pe-score-pill' : 'pe-no-value' ?>"><?= $number($domain['averages'][$phase], 2) ?></span></td><?php endforeach; ?><td class="text-end"><?= ($domain['delta'] > 0 ? '+' : '') . $number($domain['delta'], 2) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="pe-panel-empty"><p>Belum ada penilaian domain PROM pada filter ini.</p></div>
                <?php endif; ?>
                <div class="pe-skm-info d-flex align-items-center gap-3 rounded border mt-4" role="note"><i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i><p class="pe-method m-0">Rerata domain PRE/POST mencakup seluruh jawaban pada filter ini. Kolom Perubahan memakai rerata selisih POST dikurangi PRE dari pasangan valid pada domain tersebut.</p></div>
            </section>

            </div></div>
            <section class="card app-table-card mt-6 mb-6">
                <div class="card-header app-table-heading"><div><h2 class="app-table-title">Eksklusi analisis perubahan PROM</h2><p class="app-table-description">Rincian pengisian yang tidak masuk perhitungan perubahan PRE–POST pada periode terpilih.</p></div></div>
                <div class="card-body"><div class="table-responsive">
                    <table class="table align-middle fs-8 gy-2" id="pe-exclusion-table">
                        <thead><tr><th>Instrumen</th><th>MR</th><th>Lantai</th><th>Tahap</th><th class="text-end">Nilai PRE</th><th class="text-end">Nilai POST</th><th>Alasan eksklusi</th></tr></thead>
                        <tbody>
                        <?php foreach ($data['promExclusionDetails'] as $item): ?>
                            <tr><td><?= esc($item['instrument']) ?></td><td><?= esc($item['mr'] !== '' ? $item['mr'] : 'Belum tercatat') ?></td><td><?= $item['floor'] === null ? 'Belum tercatat' : 'Lantai ' . $item['floor'] ?></td><td><?= $item['phase'] === 'T0' ? 'PRE' : 'POST' ?></td><td class="text-end"><?= $number($item['pre'], 2) ?></td><td class="text-end"><?= $number($item['post'], 2) ?></td><td><?= esc($item['reason']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div></div>
            </section>
            <?php endif; ?>
            <?php endif; ?>
            <?php endif; ?>
            <script type="application/json" id="pe-chart-data"><?= json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
        <?php endif; ?>
    </div>
</main>
