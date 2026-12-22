<?php
    $website = (string) (session('website') ?? '');
    $hospital = (string) (session('orgname') ?? '');
    $hasWebsite = filter_var($website, FILTER_VALIDATE_URL) && in_array(parse_url($website, PHP_URL_SCHEME), ['http', 'https'], true);
?>
<footer class="footer py-4" id="kt_footer">
    <div class="container-fluid d-flex flex-wrap gap-3 align-items-center justify-content-between">
        <div>
            &copy; <?= date('Y') ?> <strong>Infinite</strong>
            <?php if ($hasWebsite): ?>
                <a href="<?= esc($website, 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc($hospital) ?></a>
            <?php else: ?>
                <?= esc($hospital) ?>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap gap-4">
            <span>Waktu render {elapsed_time} detik</span>
            <span>IP <?= esc($_SERVER['REMOTE_ADDR'] ?? '-') ?></span>
            <a href="<?= esc(site_url('developer/faq'), 'attr') ?>">Pusat bantuan</a>
        </div>
    </div>
</footer>
