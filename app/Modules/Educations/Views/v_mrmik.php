<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edukasi MRMIK | Infinite</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700">
    <link rel="stylesheet" href="<?= esc(base_url('assets/routingsystem/css/style.bundle.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/root/theme-palette.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/root/geometric-banner.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/educations/mrmik.css'), 'attr') ?>">
</head>
<body class="mrmik-public">
<main id="edukasi-mrmik" class="mrmik-page">
    <header class="app-geometric-banner app-module-banner mrmik-banner" aria-labelledby="mrmik-title">
        <div class="app-banner-heading">
            <h1 id="mrmik-title">Edukasi MRMIK</h1>
            <p>Materi Manajemen Rekam Medik dan Informasi Kesehatan untuk petugas rumah sakit.</p>
        </div>
    </header>

    <div class="mrmik-layout">
        <nav class="mrmik-toc" aria-labelledby="mrmik-toc-title">
            <h2 id="mrmik-toc-title" tabindex="-1">Daftar isi</h2>
            <ul class="mrmik-toc-list">
                <?php foreach ($groups as $group): ?>
                    <li>
                        <a href="#mrmik-<?= esc($group['id'], 'attr') ?>">
                            <?= esc($group['title']) ?>
                            <span><?= count($group['topics']) ?> topik</span>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>

        <div class="mrmik-content">
            <?php foreach ($groups as $group): ?>
                <?php $sectionId = 'mrmik-' . $group['id']; ?>
                <section class="mrmik-section" aria-labelledby="<?= esc($sectionId, 'attr') ?>">
                    <div class="mrmik-section-heading">
                        <h2 id="<?= esc($sectionId, 'attr') ?>" tabindex="-1"><?= esc($group['title']) ?></h2>
                        <a href="#mrmik-toc-title">Ke daftar isi <span aria-hidden="true">↑</span></a>
                    </div>
                    <div class="mrmik-topics">
                        <?php foreach ($group['topics'] as $number => $topic): ?>
                            <article class="mrmik-topic" aria-labelledby="mrmik-topik-<?= (int) $number ?>">
                                <h3 id="mrmik-topik-<?= (int) $number ?>">
                                    <span class="mrmik-topic-number"><?= (int) $number ?><span class="visually-hidden">.</span></span>
                                    <?= esc($topic['title']) ?>
                                </h3>
                                <p class="mrmik-intro"><?= esc($topic['description']) ?></p>
                                <ul class="mrmik-points">
                                    <?php foreach ($topic['points'] as $label => $detail): ?>
                                        <li>
                                            <strong><?= esc($label) ?><?= substr($label, -1) === '?' ? '' : '.' ?></strong>
                                            <?= esc($detail) ?>
                                        </li>
                                    <?php endforeach ?>
                                </ul>
                                <p class="mrmik-reference"><?= esc($topic['reference']) ?></p>
                            </article>
                        <?php endforeach ?>
                    </div>
                </section>
            <?php endforeach ?>
        </div>
    </div>
</main>
</body>
</html>
