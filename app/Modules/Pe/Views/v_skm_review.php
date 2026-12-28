<div class="prem-review-domain">
    <h3>Jawaban SKM</h3>
    <?php foreach ($skmReview['answers'] as $index => $answer): ?>
        <?php $options = \Modules\Pe\Config\SkmQuestionnaire::options($answer); ?>
        <div class="prem-review-item">
            <p><?= $index + 1 ?>. <?= esc($answer['question_text']) ?></p>
            <span class="prem-review-value"><?= esc((string) $answer['score']) ?> — <?= esc($options[(int) $answer['score']] ?? 'Label jawaban tidak tersedia') ?></span>
        </div>
    <?php endforeach; ?>
</div>
<div class="prem-review-domain"><h3>Saran dan Masukan SKM</h3><p class="prem-suggestion-review"><?= esc(trim($skmReview['suggestions']) !== '' ? $skmReview['suggestions'] : 'Tidak diisi.') ?></p></div>
