<div class="pe-page-heading app-page-heading">
    <div>
        <h1>Dashboard <?= esc($dashboardType) ?></h1>
        <p><?= esc([
            'SKM' => 'Pantau kepuasan masyarakat dan masukan pasien.',
            'PREM' => 'Analisis pengalaman pasien berdasarkan pengisian di IGD, Rawat Jalan, dan Rawat Inap.',
            'PROM' => 'Pantau hasil perawatan dan perubahan kondisi pasien dari pengukuran PRE dan POST.',
        ][$dashboardType]) ?></p>
    </div>
</div>
