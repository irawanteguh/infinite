<div id="ur-executive" class="prem-page pe-dashboard ur-dashboard">
    <section class="prem-card ur-filterbar app-filter-card" aria-labelledby="ur-filter-title">
        <div class="ur-filter-heading app-filter-heading"><span class="prem-eyebrow">CAKUPAN DATA</span><h2 id="ur-filter-title"><i class="bi bi-funnel me-2" aria-hidden="true"></i>Filter dashboard</h2><p>Pilih bulan pulang dan jenis layanan untuk menyesuaikan ringkasan.</p></div>
        <div class="ur-filters app-filter-fields">
            <div class="ur-filter"><label for="ur-month">Bulan pulang</label><select data-control="select2" data-minimum-results-for-search="0" data-placeholder="Pilih bulan" id="ur-month" class="form-select form-select-sm form-select-solid"><option value="all" selected>Pilih semua</option><?php foreach (['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'] as $i => $month): ?><option value="<?= $i + 1 ?>"><?= $month ?></option><?php endforeach; ?></select></div>
            <div class="ur-filter"><label for="ur-service">Jenis layanan</label><select data-control="select2" data-minimum-results-for-search="0" data-placeholder="Pilih jenis layanan" id="ur-service" class="form-select form-select-sm form-select-solid"><option value="all" selected>Pilih semua</option><option value="1">Rawat inap</option><option value="2">Rawat jalan</option></select></div>
        </div>
        <span class="ur-filter-note me-2"><i class="bi bi-info-circle me-2" aria-hidden="true"></i>Tahun mengikuti filter periode di atas. Data berdasarkan tanggal pulang.</span>
        <div class="ur-scope app-filter-scope"><i class="bi bi-calendar-range" aria-hidden="true"></i><span id="ur-coverage">Memuat cakupan data…</span></div>
    </section>
    <div id="ur-status" class="ur-status" role="status" aria-live="polite" hidden>Memuat ringkasan…</div>
    <div id="ur-content" hidden>
        <section class="pe-kpis ur-kpis" id="ur-kpis" aria-label="Indikator utama"></section>
        <div class="row g-6 mb-6 ur-comparison-row">
            <div class="col-12 col-lg-6 d-flex flex-column">
            <section class="prem-card pe-panel ur-panel h-100 d-flex flex-column"><div class="pe-panel-heading ur-panel-head"><div><div class="prem-eyebrow ur-eyebrow"><i class="bi bi-graph-up-arrow me-2"></i>PERBANDINGAN TARIF</div><h2>Tren perbandingan tarif</h2><p id="ur-finance-description">Perbandingan tarif RS dengan INA-CBG per bulan pada cakupan terpilih.</p></div><span class="pe-panel-label ur-tag">Rupiah</span></div><ul class="nav nav-tabs app-nav-tabs mb-4" id="ur-finance-tabs" role="tablist" aria-label="Sumber perbandingan tarif">
                <li class="nav-item" role="presentation"><button class="nav-link active" id="ur-finance-tab-inacbg" type="button" role="tab" aria-selected="true" aria-controls="ur-finance-panel" tabindex="0" data-finance-source="inacbg">INA-CBG</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" id="ur-finance-tab-idrg" type="button" role="tab" aria-selected="false" aria-controls="ur-finance-panel" tabindex="-1" data-finance-source="idrg">iDRG</button></li>
            </ul><div class="row g-3 mb-4 ur-finance-totals" aria-label="Akumulasi tarif sesuai filter">
                <div class="col-6"><div class="border rounded p-3 h-100"><span class="d-block text-muted fs-8 mb-1">Total Tarif RS</span><strong class="d-block fs-5 fw-bold" id="ur-finance-total-rs">—</strong></div></div>
                <div class="col-6"><div class="border rounded p-3 h-100"><span class="d-block text-muted fs-8 mb-1" id="ur-finance-total-label">Total INA-CBG</span><strong class="d-block fs-5 fw-bold text-primary" id="ur-finance-total-selected">—</strong></div></div>
            </div><div id="ur-finance-panel" role="tabpanel" aria-labelledby="ur-finance-tab-inacbg" tabindex="0"><div id="ur-finance-chart" class="ur-chart" role="img" aria-label="Tren tarif RS dan INA-CBG per bulan"></div></div><div class="ur-crr-note mt-auto" role="note"><i class="bi bi-info-circle" aria-hidden="true"></i><div>Nilai merupakan akumulasi tarif berdasarkan bulan pulang, layanan, dan tahun yang dipilih. Tarif RS menjadi acuan pembanding tarif INA-CBG dan iDRG. Perbandingan ini bukan laba atau rugi aktual rumah sakit.</div></div></section>
            </div>
            <div class="col-12 col-lg-6 d-flex flex-column">
        <section class="prem-card pe-panel ur-panel h-100 d-flex flex-column" aria-labelledby="ur-crr-title">
            <div class="pe-panel-heading ur-panel-head"><div><div class="prem-eyebrow ur-eyebrow"><i class="bi bi-graph-up-arrow me-2" aria-hidden="true"></i>RASIO CAKUPAN</div><h2 id="ur-crr-title">Tren Cost Recovery Rate (CRR)</h2><p id="ur-crr-description">Rasio INA-CBG terhadap tarif RS per layanan, dengan acuan 100%.</p></div><span class="pe-panel-label ur-tag">Persentase</span></div>
            <ul class="nav nav-tabs app-nav-tabs mb-4" id="ur-crr-tabs" role="tablist" aria-label="Sumber tarif Cost Recovery Rate">
                <li class="nav-item" role="presentation"><button class="nav-link active" id="ur-crr-tab-inacbg" type="button" role="tab" aria-selected="true" aria-controls="ur-crr-panel" tabindex="0" data-crr-source="inacbg">INA-CBG</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" id="ur-crr-tab-idrg" type="button" role="tab" aria-selected="false" aria-controls="ur-crr-panel" tabindex="-1" data-crr-source="idrg">iDRG</button></li>
            </ul>
            <div class="row g-3 mb-4" aria-label="Cost Recovery Rate sesuai filter">
                <div class="col-6"><div class="border rounded p-3 h-100"><span class="d-block text-muted fs-8 mb-1">Rawat jalan</span><strong class="d-block fs-5 fw-bold text-primary" id="ur-crr-outpatient">—</strong></div></div>
                <div class="col-6"><div class="border rounded p-3 h-100"><span class="d-block text-muted fs-8 mb-1">Rawat inap</span><strong class="d-block fs-5 fw-bold text-primary" id="ur-crr-inpatient">—</strong></div></div>
            </div>
            <div id="ur-crr-panel" role="tabpanel" aria-labelledby="ur-crr-tab-inacbg" tabindex="0"><div id="ur-crr-chart" class="ur-chart" role="img" aria-label="Tren CRR INA-CBG bulanan"></div></div>
            <div class="ur-crr-note mt-auto" role="note"><i class="bi bi-info-circle" aria-hidden="true"></i><div>Bulan tanpa data atau dengan tarif RS nol ditampilkan sebagai jeda. CRR tiap layanan dihitung dari total tarif layanan tersebut, bukan rata-rata persentase bulanan. Rasio ini membandingkan tarif, bukan laba atau rugi aktual.</div></div>
        </section>
            </div>
        </div>
        <div class="row g-6 mb-6 ur-service-row ur-context-row" aria-label="Rincian kinerja dan komponen tarif">
            <div class="col-12 col-lg-8">
            <section class="prem-card pe-panel ur-panel"><div class="pe-panel-heading ur-panel-head"><div><div class="prem-eyebrow ur-eyebrow">KINERJA PER BULAN</div><h2>Rekap kinerja bulanan</h2><p>Rincian episode, tarif, selisih, dan CRR per bulan sesuai layanan.</p></div></div><ul class="nav nav-tabs app-nav-tabs mb-4" id="ur-monthly-tabs" role="tablist" aria-label="Cakupan layanan"><li class="nav-item" role="presentation"><button class="nav-link active" id="ur-monthly-tab-all" type="button" role="tab" aria-selected="true" aria-controls="ur-monthly-panel" tabindex="0" data-service="all">Summary</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="ur-monthly-tab-2" type="button" role="tab" aria-selected="false" aria-controls="ur-monthly-panel" tabindex="-1" data-service="2">Rawat Jalan</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="ur-monthly-tab-1" type="button" role="tab" aria-selected="false" aria-controls="ur-monthly-panel" tabindex="-1" data-service="1">Rawat Inap</button></li></ul><div id="ur-monthly-panel" role="tabpanel" aria-labelledby="ur-monthly-tab-all" tabindex="0"><div class="ur-table-wrap ur-monthly-table-wrap"><table id="ur-monthly-table" data-datatable="manual" class="table pe-table align-middle ur-table fs-8 gy-2"><thead><tr><th>Bulan</th><th>Episode</th><th>Tarif RS</th><th>Total INA-CBG</th><th>Selisih tarif</th><th>Rasio CRR</th></tr></thead><tbody id="ur-monthly"></tbody></table></div></div></section>
            </div>
            <div class="col-12 col-lg-4">
            <section class="prem-card pe-panel ur-panel"><div class="pe-panel-heading ur-panel-head"><div><div class="prem-eyebrow ur-eyebrow">KOMPONEN TARIF RS</div><h2>Komponen tarif RS terbesar</h2><p>Enam komponen dengan akumulasi tarif RS tertinggi pada layanan terpilih.</p></div></div><ul class="nav nav-tabs app-nav-tabs mb-4" id="ur-cost-tabs" role="tablist" aria-label="Cakupan layanan"><li class="nav-item" role="presentation"><button class="nav-link active" id="ur-cost-tab-all" type="button" role="tab" aria-selected="true" aria-controls="ur-cost-panel" tabindex="0" data-service="all">Summary</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="ur-cost-tab-2" type="button" role="tab" aria-selected="false" aria-controls="ur-cost-panel" tabindex="-1" data-service="2">Rawat Jalan</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="ur-cost-tab-1" type="button" role="tab" aria-selected="false" aria-controls="ur-cost-panel" tabindex="-1" data-service="1">Rawat Inap</button></li></ul><div id="ur-cost-panel" role="tabpanel" aria-labelledby="ur-cost-tab-all" tabindex="0"><div id="ur-components"></div></div></section>
            </div>
        </div>
        <div class="row g-6 mb-6 ur-context-row" aria-label="Aktivitas dan kompleksitas pelayanan">
            <div class="col-12 col-lg-6">
            <section class="prem-card pe-panel ur-panel h-100"><div class="pe-panel-heading ur-panel-head"><div><h2>Volume pelayanan bulanan</h2><p>Jumlah episode rawat jalan dan rawat inap berdasarkan bulan pulang.</p></div></div><div id="ur-visit-chart" class="ur-chart" role="img" aria-label="Tren episode rawat inap dan rawat jalan per bulan"></div></section>
            </div>
            <div class="col-12 col-lg-6">
            <section class="prem-card pe-panel ur-panel h-100" aria-labelledby="ur-cmi-title">
                <div class="pe-panel-heading ur-panel-head"><div><h2 id="ur-cmi-title">Tren Casemix Index (CMI)</h2><p>Rata-rata bobot INA-CBG per bulan untuk episode yang cocok dengan master bobot.</p></div></div>
                <div id="ur-cmi-chart" class="ur-chart" role="img" aria-label="Casemix Index bulanan rawat inap dan rawat jalan"><p class="ur-empty">Memuat Casemix Index…</p></div>
            </section>
            </div>
        </div>
        <div class="row g-6 mb-6 ur-context-row" aria-label="Profil dan tren severity rawat inap">
        <div class="col-12 col-lg-4">
        <section class="prem-card pe-panel ur-panel h-100"><div class="pe-panel-heading ur-panel-head"><div><h2>Profil severity rawat inap</h2><p>Distribusi tingkat keparahan dan indikator lama rawat pada periode terpilih.</p></div></div><div id="ur-severity"></div><div class="ur-mini-grid" id="ur-clinical"></div></section>
        </div>
        <div class="col-12 col-lg-8">
        <section class="prem-card pe-panel ur-panel h-100" aria-labelledby="ur-severity-monthly-title">
            <div class="pe-panel-heading ur-panel-head"><div><h2 id="ur-severity-monthly-title">Tren severity rawat inap</h2><p>Perkembangan episode SL I, SL II, SL III, dan severity lainnya per bulan.</p></div></div>
            <div id="ur-severity-monthly-chart" class="ur-chart" role="img" aria-label="Komposisi severity rawat inap per bulan"></div>
            <div id="ur-severity-monthly-mix" class="ur-severity-mix" aria-label="Jumlah dan proporsi severity rawat inap"></div>
        </section>
        </div>
        </div>
        <div class="row g-6 mb-6 ur-code-row ur-context-row" aria-label="Profil diagnosis dan prosedur">
            <?php foreach (['diagnosis' => 'Diagnosis', 'procedure' => 'Prosedur'] as $kind => $label): ?>
            <div class="col-12 col-lg-6">
                <section class="prem-card pe-panel ur-panel h-100" aria-labelledby="ur-<?= $kind ?>-title">
                    <div class="pe-panel-heading ur-panel-head"><div><h2 id="ur-<?= $kind ?>-title">20 <?= strtolower($label) ?> paling sering tercatat</h2><p><?= $label === 'Diagnosis' ? 'Peringkat diagnosis utama dan sekunder' : 'Peringkat prosedur' ?> menurut jumlah episode pada cakupan layanan terpilih.</p></div></div>
                    <ul class="nav nav-tabs app-nav-tabs mb-4" id="ur-<?= $kind ?>-tabs" role="tablist" aria-label="Cakupan layanan <?= strtolower($label) ?>">
                        <?php foreach (['all' => 'Summary', '2' => 'Rawat Jalan', '1' => 'Rawat Inap'] as $care => $careLabel): ?>
                        <li class="nav-item" role="presentation"><button class="nav-link<?= $care === 'all' ? ' active' : '' ?>" id="ur-<?= $kind ?>-tab-<?= $care ?>" type="button" role="tab" aria-selected="<?= $care === 'all' ? 'true' : 'false' ?>" aria-controls="ur-<?= $kind ?>-panel" tabindex="<?= $care === 'all' ? '0' : '-1' ?>" data-service="<?= $care ?>"><?= $careLabel ?></button></li>
                        <?php endforeach; ?>
                    </ul>
                    <div id="ur-<?= $kind ?>-panel" role="tabpanel" aria-labelledby="ur-<?= $kind ?>-tab-all" tabindex="0"><div id="ur-<?= $kind ?>-ranking" class="ur-code-ranking" aria-live="polite"><p class="ur-empty">Menunggu data peringkat…</p></div></div>
                    <div id="ur-<?= $kind ?>-pagination" class="ur-code-pagination" hidden></div>
                </section>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>
