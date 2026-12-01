<header class="app-geometric-banner app-module-banner rounded-4 p-6 p-md-8 mb-6">
    <div class="app-banner-heading">
        <h1 class="mb-2"><?= !empty($departmentSummary) ? 'Ringkasan indikator departemen' : 'Ringkasan indikator' ?></h1>
        <p><?= !empty($departmentSummary) ? 'Pantau indikator yang disetujui pada unit terpilih. Pilihan departemen mengikuti penugasan akun Anda.' : 'Pantau ketercapaian target, pengisian bulanan, dan kinerja departemen pada periode terpilih.' ?></p>
    </div>
    <span class="badge badge-light-info mt-4"><i class="bi bi-calendar3 me-2" aria-hidden="true"></i>Periode <strong class="ms-1" data-summary-period><?= esc($selectedPeriod ?: '—') ?></strong></span>
</header>
