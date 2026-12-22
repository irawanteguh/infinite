<section class="prem-card pe-panel mb-6" aria-labelledby="pe-floor-title">
    <div class="pe-panel-heading">
        <div>
            <h2 id="pe-floor-title">Lantai pelayanan Rawat Inap</h2>
            <p>Rerata skor per lantai, diurutkan dari nilai tertinggi.</p>
        </div>
    </div>
        <p><?= $number($floorAnalytics['recorded'], 0) ?> respons dengan lantai tercatat · <?= $number($floorAnalytics['unknown'], 0) ?> respons dengan lantai belum tercatat</p>
        <?php if ($floorAnalytics['recorded']): ?>
            <div class="pe-domain-progress">
                <?php foreach ($floorAnalytics['floors'] as $floor => $item): $width = ($item['average'] ?? 0) / $floorAnalytics['scale'] * 100; ?>
                    <div class="pe-domain-progress-item">
                        <div class="pe-domain-progress-heading"><span>Lantai <?= $floor ?></span><strong><?= $item['average'] === null ? 'Belum ada skor' : $number($item['average'], 2) . ' / ' . $floorAnalytics['scale'] ?></strong></div>
                        <div class="pe-dist-track" aria-hidden="true"><span style="width:<?= $width ?>%"></span></div>
                        <div class="pe-progress-description"><?= $number($item['count'], 0) ?> respons</div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="mb-0">Belum ada respons dengan lantai tercatat pada periode ini.</p>
        <?php endif; ?>
        <?php if ($isPrem): ?><p class="pe-method mt-4 mb-0">Lantai berasal dari respons SKM aktif yang tertaut.</p><?php endif; ?>
</section>
