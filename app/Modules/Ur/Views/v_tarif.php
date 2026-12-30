<?php
$tabFilters = ['year' => $selectedYear, 'month' => $selectedMonth ?: '', 'service' => $selectedService];
?>
<nav aria-label="Jenis selisih tarif">
    <ul class="nav nav-tabs app-nav-tabs mb-5">
        <?php foreach (['positif' => 'Positif', 'negatif' => 'Negatif'] as $type => $label): ?>
            <li class="nav-item"><a data-tariff-tab class="nav-link<?= $tariffType === $type ? ' active' : '' ?>"<?= $tariffType === $type ? ' aria-current="page"' : '' ?> href="<?= esc(site_url('ur/tarif') . '?' . http_build_query(['type' => $type] + $tabFilters), 'attr') ?>"><?= esc($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
<p class="text-muted mb-4">Pengelompokan Positif/Negatif mengikuti flag INA-CBG tersimpan. Selisih dan flag INA-CBG/iDRG berasal dari hasil Sync atau impor; data yang belum tersedia tidak dihitung ulang dari tarif sumber.</p>
<?= view('Modules\\Ur\\Views\\v_tarif' . $tariffType, ['selectedMonth' => $selectedMonth, 'selectedService' => $selectedService]) ?>
