<div class="row g-6 mb-6 pe-feedback-row">
    <?php foreach (\Modules\Pe\Config\PremFeedback::FIELDS as $field => $label): ?>
        <?php $feedback = $data['premFeedback'][$field]; ?>
        <div class="col-12 col-lg-6">
            <section class="prem-card pe-panel h-100" aria-labelledby="pe-feedback-<?= esc($field, 'attr') ?>">
                <div class="pe-panel-heading">
                    <div>
                        <h2 id="pe-feedback-<?= esc($field, 'attr') ?>"><?= esc($label) ?></h2>
                        <p><?= $number($feedback['total'], 0) ?> jawaban tertulis sesuai periode dan layanan. Ukuran kata mengikuti jumlah jawaban yang memuatnya.</p>
                    </div>
                </div>
                <?php if ($feedback['words']): ?>
                    <?php $maxWord = max(array_column($feedback['words'], 'count')); ?>
                    <ul class="app-word-cloud list-unstyled mb-0" aria-label="Kata yang paling sering muncul">
                        <?php foreach ($feedback['words'] as $index => $word): ?>
                            <li class="app-cloud-word <?= $word['sentiment'] === 'negative' ? 'app-cloud-negative' : 'app-cloud-color-' . ($index % 4) ?>"
                                style="font-size:<?= 13 + round(25 * sqrt($word['count'] / $maxWord)) ?>px"
                                title="<?= $number($word['count'], 0) ?> jawaban"><?= esc($word['word']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="pe-panel-empty"><p><?= $feedback['total'] ? 'Belum ada kata yang dapat ditampilkan.' : 'Belum ada jawaban pada filter ini.' ?></p></div>
                <?php endif; ?>
            </section>
        </div>
    <?php endforeach; ?>
</div>
