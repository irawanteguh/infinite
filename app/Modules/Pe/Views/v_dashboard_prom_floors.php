<?php
$promFloors = $data['promFloors']['floors'];
$maxPairs = max(1, max(array_column($promFloors, 'pairs')));
?>
<section class="prem-card pe-panel mb-6" aria-labelledby="pe-prom-floor-title">
    <div class="pe-panel-heading">
        <div>
            <h2 id="pe-prom-floor-title">Kelengkapan PROM per lantai</h2>
            <p>Jumlah pasangan lengkap per lantai, diurutkan dari yang terbanyak.</p>
        </div>
    </div>
    <div class="pe-domain-progress">
        <?php foreach ($promFloors as $floor => $item): ?>
            <div class="pe-domain-progress-item">
                <div class="pe-domain-progress-heading">
                    <span><?= $floor === 'unknown' ? 'Lantai belum tercatat' : 'Lantai ' . $floor ?></span>
                    <strong><?= $number($item['pairs'], 0) ?> pasangan lengkap</strong>
                </div>
                <div class="pe-dist-track" aria-hidden="true"><span style="width:<?= $item['pairs'] / $maxPairs * 100 ?>%"></span></div>
                <div class="pe-progress-description">
                    <?= $number($item['T0'], 0) ?> PRE · <?= $number($item['T1'], 0) ?> POST ·
                    Tanpa pasangan: <?= $number($item['unmatchedT0'], 0) ?> PRE dan <?= $number($item['unmatchedT1'], 0) ?> POST
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="pe-method mt-4 mb-0">Pengisian dihitung pada lantai yang dipilih pada tahap masing-masing. Pasangan lengkap dihitung satu kali pada lantai PRE. <?= $number($data['promFloors']['differentFloors'], 0) ?> pasangan memiliki lantai PRE dan POST yang berbeda.</p>
</section>
