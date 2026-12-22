<?php
$tabs = [];
if ($catalog) $tabs['overview'] = ['grid-1x2', 'Ringkasan'];
if (isset($catalog['episode'])) {
    $tabs['use'] = ['activity','Utilisasi'];
    $tabs['finance'] = ['wallet2','Finansial'];
    if (isset($catalog['episode']['dimensions']['physician'])) {
        $tabs['clinical'] = ['diagram-3','Klinis'];
        $tabs['doctor'] = ['people','DPJP'];
    }
}
if (isset($catalog['claim'])) $tabs['claim'] = ['file-earmark-check','Klaim'];
if ($catalog) $tabs['explore'] = ['bezier2','Explorer'];
$tabs['library'] = ['folder2-open','Laporan & impor'];
$packages = array_unique(array_map(static fn($route) => explode('/', $route)[0], array_keys($reports)));
?>
<div id="claim-studio" data-endpoint="<?= esc(site_url('klaim/intelligence/explore'), 'attr') ?>"
     data-catalog="<?= esc(json_encode($catalog, JSON_THROW_ON_ERROR), 'attr') ?>">
    <section class="app-geometric-banner app-module-banner ci-banner" aria-labelledby="ci-title">
        <div class="app-banner-heading">
            <h1 id="ci-title">Claim Intelligence</h1>
            <p>Telusuri pola pelayanan, tarif, dan hasil verifikasi klaim berdasarkan tanggal pulang.</p>
        </div>
    </section>
    <nav class="nav nav-tabs app-nav-tabs ci-tabs" aria-label="Analisis klaim">
        <?php foreach ($tabs as $id => [$icon,$label]): ?>
            <a class="nav-link" href="#<?= $id ?>" data-tab="<?= $id ?>"><i class="bi bi-<?= $icon ?> me-2" aria-hidden="true"></i><?= esc($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div id="ci-work" <?= !$catalog ? 'hidden' : '' ?>>
        <section class="app-filter-card" aria-labelledby="ci-filter-title">
            <div class="app-filter-heading">
                <h2 id="ci-filter-title">Cakupan analisis</h2>
                <p>Filter berlaku langsung. Kartu membandingkan periode yang dipilih dengan periode yang sama setahun sebelumnya.</p>
            </div>
            <form id="ci-filters" class="app-filter-fields">
                <?= csrf_field() ?>
                <div><label for="ci-year">Tahun pulang</label><select id="ci-year" class="form-select form-select-sm form-select-solid" data-control="select2" data-minimum-results-for-search="0">
                    <?php foreach (range((int)date('Y'),2014) as $year): ?><option><?= $year ?></option><?php endforeach; ?>
                </select></div>
                <div><label for="ci-month">Bulan</label><select id="ci-month" class="form-select form-select-sm form-select-solid" data-control="select2" data-minimum-results-for-search="0">
                    <option value="">Semua bulan</option>
                    <?php foreach (['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'] as $i=>$month): ?>
                        <option value="<?= $i+1 ?>"><?= $month ?></option>
                    <?php endforeach; ?>
                </select></div>
                <div><label for="ci-service">Layanan</label><select id="ci-service" class="form-select form-select-sm form-select-solid" data-control="select2" data-minimum-results-for-search="0">
                    <option value="">Semua layanan</option><option value="1">Rawat inap</option><option value="2">Rawat jalan</option>
                </select></div>
                <button class="btn btn-sm btn-light-primary" type="submit"><i class="bi bi-arrow-clockwise"></i>Perbarui</button>
                <div id="ci-status" class="app-filter-options" role="group" aria-label="Status BAHV" hidden>
                    <?php foreach ([''=>'Semua status','PENDING'=>'Pending','TIDAK LAYAK'=>'Tidak layak','DISPUTE'=>'Dispute'] as $key=>$status): ?>
                        <button type="button" class="btn btn-sm app-filter-option" data-status="<?= $key ?>" aria-pressed="<?= $key === '' ? 'true' : 'false' ?>"><?= $status ?></button>
                    <?php endforeach; ?>
                </div>
            </form>
        </section>
        <section id="ci-controls" class="ci-panel" aria-labelledby="ci-config" hidden>
            <header><div><h2 id="ci-config">Analytics Explorer</h2><p>Pilih dua dimensi untuk melihat hubungan antarkelompok. Klik kelompok untuk mempersempit hasil.</p></div>
                <div class="ci-actions"><button id="ci-save" class="btn btn-sm btn-light-primary"><i class="bi bi-star"></i>Favorit</button>
                    <button id="ci-restore" class="btn btn-sm btn-light-primary" hidden>Buka favorit</button></div>
            </header>
            <div class="ci-selectors">
                <?php foreach (['source'=>'Sumber','dimension'=>'Dimensi','split'=>'Dimensi kedua','metric'=>'Ukuran','aggregation'=>'Agregasi','sort'=>'Urutan','chart'=>'Visualisasi'] as $key=>$label): ?>
                    <div><label for="ci-<?= $key ?>"><?= $label ?></label><select id="ci-<?= $key ?>" class="form-select form-select-sm form-select-solid" data-control="select2" data-minimum-results-for-search="0"></select></div>
                <?php endforeach; ?>
            </div>
            <div id="ci-chips" class="ci-actions"></div>
        </section>
        <div id="ci-message" role="status" aria-live="polite"></div>
        <div id="ci-output" aria-busy="false"></div>
    </div>
    <section id="ci-library" <?= $catalog ? 'hidden' : '' ?>>
        <div class="ci-panel">
            <header><div><h2>Data dan laporan khusus</h2><p>Buka laporan sesuai izin Anda. Setiap laporan memakai filter sendiri. Periksa jumlah berhasil dan gagal sesudah impor.</p></div>
                <div class="ci-actions">
                    <?php if (in_array('ur', $packages, true) && session()->get('koders')): ?>
                        <button type="button" class="btn btn-sm btn-light-primary" data-bs-toggle="modal" data-bs-target="#modal_upload_txt_eklaim"><i class="bi bi-filetype-txt"></i>Impor e-Klaim</button>
                    <?php endif; ?>
                    <?php if (in_array('klaim', $packages, true) && session()->get('kodeppk')): ?>
                        <button type="button" class="btn btn-sm btn-light-primary" data-bs-toggle="modal" data-bs-target="#modal_upload_txt_bahv"><i class="bi bi-filetype-txt"></i>Impor BAHV</button>
                    <?php endif; ?>
                </div>
            </header>
            <?php if (!$catalog): ?><p>Ringkasan memerlukan akses Dashboard UR, Data e-Klaim, atau Pending dan kode organisasi yang sesuai.</p><?php endif; ?>
            <div class="ci-reports">
                <?php foreach ($groups as $title=>$routes):
                    $visible = array_intersect($routes, array_keys($reports));
                    if (!$visible) continue; ?>
                    <div><h3><?= esc($title) ?></h3>
                        <?php foreach ($visible as $route): ?>
                            <a href="<?= esc(site_url($route),'attr') ?>"><?= esc($reports[$route]) ?><i class="bi bi-arrow-up-right"></i></a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>
