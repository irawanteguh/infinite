<?php
$guideByPackage = [];
$guideByRoute = [];
foreach ($guides as $guide) {
    $package = explode('/', $guide['route'])[0];
    if (!isset($guideByPackage[$package])) $guideByPackage[$package] = $guide['id'];
    $guideByRoute[strtolower($guide['route'])] = $guide['id'];
}
$renderTree = function (array $nodes) use (&$renderTree, $guideByPackage, $guideByRoute): void {
    foreach ($nodes as $node) {
        $route = strtolower(trim((string) $node['package']) . '/' . trim((string) $node['def_controller']));
        $guideId = $guideByRoute[$route] ?? $guideByPackage[strtolower((string) $node['package'])] ?? '';
        ?>
        <li>
            <?php if ($node['children']): ?><details open class="help-tree-branch"><summary><?= esc($node['modules_name']) ?></summary><ul><?php endif ?>
            <?php if (\App\Libraries\ModuleAccess::hasRoute($node) || !$node['children']): ?>
                <?php if ($guideId): ?>
                    <a class="help-nav-link" href="#guide-<?= esc($guideId, 'attr') ?>" data-help-nav="<?= esc($guideId, 'attr') ?>" data-help-menu="<?= esc($node['modules_name'], 'attr') ?>" data-help-route="<?= esc($route, 'attr') ?>" data-help-url="<?= $node['canOpen'] ? esc(site_url($route), 'attr') : '' ?>">
                        <i class="bi bi-file-earmark-text" aria-hidden="true"></i><span><?= esc($node['modules_name']) ?></span>
                        <?php if (!$node['canOpen']): ?><i class="bi bi-lock fs-8" aria-label="Akses modul belum diberikan"></i><?php endif ?>
                    </a>
                <?php else: ?>
                    <span class="help-tree-unmapped"><?= esc($node['modules_name']) ?><small>Panduan khusus belum tersedia</small></span>
                    <?php if ($node['canOpen']): ?><a class="help-nav-link fs-8" href="<?= esc(site_url($route), 'attr') ?>">Buka halaman <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a><?php endif ?>
                <?php endif ?>
            <?php endif ?>
            <?php if ($node['children']): $renderTree($node['children']); ?></ul></details><?php endif ?>
        </li>
        <?php
    }
};
$sections = ['overview' => 'Ringkasan', 'steps' => 'Langkah penggunaan', 'filters' => 'Filter & akses', 'visual' => 'Panduan visual', 'analytics' => 'Data & perhitungan', 'faq' => 'Tanya jawab'];
?>
<div id="help-center" class="d-flex flex-column gap-6">
    <header class="app-geometric-banner app-module-banner p-6 p-md-8" aria-labelledby="help-title">
        <div class="app-banner-heading">
            <span class="badge badge-light-primary mb-3">INFINITE KNOWLEDGE CENTER</span>
            <h1 id="help-title">Panduan kerja, dalam satu tempat.</h1>
            <p>Jelajahi modul, ikuti langkah penggunaan, dan pahami sumber data di balik setiap analisis.</p>
        </div>
        <label for="help-search" class="text-white fw-bold mb-2">Apa yang ingin Anda pelajari?</label>
        <input id="help-search" type="search" class="form-control form-control-solid" placeholder="Cari menu, periode, numerator, impor…" autocomplete="off" aria-controls="help-articles">
    </header>
    <div class="help-layout">
        <aside class="card help-sidebar">
            <div class="card-body p-4">
                <h2 class="fs-5 mb-2">Jelajahi modul</h2>
                <p class="text-muted fs-8">Seluruh menu aktif beserta submodulnya. Ikon kunci menunjukkan akses belum diberikan.</p>
                <div class="d-flex gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-light-primary" id="help-expand">Buka semua</button>
                    <button type="button" class="btn btn-sm btn-light" id="help-collapse">Tutup semua</button>
                </div>
                <nav aria-label="Tree modul dan submodul" class="help-tree">
                    <a href="#help-articles" class="help-nav-link" data-help-all><i class="bi bi-grid" aria-hidden="true"></i> Semua panduan</a>
                    <ul><?php $renderTree($menuTree); ?></ul>
                    <details open><summary>Panduan per kelompok</summary><ul>
                        <?php foreach ($guides as $guide): ?><li><a href="#guide-<?= esc($guide['id'], 'attr') ?>" class="help-nav-link" data-help-nav="<?= esc($guide['id'], 'attr') ?>"><?= esc($guide['name']) ?></a></li><?php endforeach ?>
                    </ul></details>
                </nav>
            </div>
        </aside>
        <main id="help-articles" class="help-main" aria-label="Panduan modul">
            <div class="d-flex justify-content-between align-items-center gap-3 mb-4">
                <p id="help-count" class="text-gray-700 mb-0" role="status" aria-live="polite"><?= count($guides) ?> panduan tersedia</p>
                <button type="button" id="help-reset" class="btn btn-sm btn-light-primary">Reset pencarian</button>
            </div>
            <div id="help-selection" class="alert alert-primary" hidden>
                <strong id="help-selection-title"></strong><p class="mb-2">Panduan di bawah menjelaskan kelompok modul menu ini. Detail tombol dan filter dapat berbeda menurut halaman serta izin akun.</p>
                <a id="help-selection-open" class="btn btn-sm btn-primary" hidden>Buka halaman</a>
            </div>
            <div id="help-empty" class="alert alert-warning" hidden><h2 class="fs-5">Panduan belum ditemukan</h2><p class="mb-0">Gunakan kata lain atau reset pencarian.</p></div>
            <div class="d-flex flex-column gap-6">
            <?php foreach ($guides as $guide): $id = 'guide-' . $guide['id']; $metrics = $analytics[$guide['id']] ?? []; $visuals = \Modules\Developer\Config\HelpGuides::visuals($guide['id']); ?>
                <article class="card help-article" id="<?= esc($id, 'attr') ?>" data-help-article="<?= esc($guide['id'], 'attr') ?>">
                    <div class="card-body p-5 p-md-7">
                        <div class="d-flex flex-wrap justify-content-between gap-3 mb-5">
                            <div><span class="badge badge-light-primary mb-3"><?= esc($guide['module']) ?></span><h2 class="fs-2 fw-bold mb-2"><?= esc($guide['name']) ?></h2><p class="text-muted mb-0"><?= esc($guide['description']) ?></p></div>
                            <?php if ($guide['canOpen']): ?><a href="<?= esc(site_url($guide['route']), 'attr') ?>" class="btn btn-sm btn-light-primary align-self-start">Buka modul <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a><?php endif ?>
                        </div>
                        <nav class="help-toc" aria-label="Daftar isi <?= esc($guide['name'], 'attr') ?>">
                            <ul class="nav nav-tabs app-nav-tabs">
                            <?php foreach ($sections as $key => $label): if (($key === 'analytics' && !$metrics) || ($key === 'visual' && !$visuals)) continue; ?>
                                <li class="nav-item"><a class="nav-link" data-help-anchor href="#<?= esc($id . '-' . $key, 'attr') ?>"><?= esc($label) ?></a></li>
                            <?php endforeach ?>
                            </ul>
                        </nav>
                        <section class="help-section" id="<?= esc($id, 'attr') ?>-overview"><h3>Ringkasan</h3><p><?= esc($guide['description']) ?></p><p class="text-muted mb-0">Mulai dari langkah penggunaan, tentukan filter dan periode, lalu periksa hasil. Tautan Buka modul hanya tersedia jika akun memiliki akses.</p></section>
                        <section class="help-section" id="<?= esc($id, 'attr') ?>-steps"><h3>Langkah penggunaan</h3><p class="text-muted">Ikuti urutan berikut sesuai pekerjaan Anda.</p><ol class="help-steps">
                            <?php foreach ($guide['steps'] as $step): ?><li><?php foreach (array_chunk(preg_split('/(?<!No\.)(?<=[.!?])\s+(?=[A-Z])/u', $step), 3) as $paragraph): ?><p class="mb-3"><?= esc(implode(' ', $paragraph)) ?></p><?php endforeach ?></li><?php endforeach ?>
                        </ol></section>
                        <section class="help-section" id="<?= esc($id, 'attr') ?>-filters"><h3>Filter, periode, dan akses</h3><div class="bg-light rounded p-4 mb-3"><h4 class="fs-6">Filter & periode</h4><p class="mb-0"><?= esc($guide['filters']) ?></p></div><div class="d-flex gap-3"><i class="bi bi-shield-check text-primary" aria-hidden="true"></i><p class="mb-0"><?= esc($guide['access']) ?></p></div></section>
                        <?php if ($visuals): ?><section class="help-section" id="<?= esc($id, 'attr') ?>-visual"><h3>Panduan visual</h3><p class="text-muted">Panah merah menunjukkan kontrol yang perlu diperhatikan. Baca keterangan setiap gambar sebelum melakukan tindakan.</p>
                            <?php foreach ($visuals as $visual): ?>
                                <figure class="help-figure border rounded p-3"><div class="help-shot"><img src="<?= esc(base_url($visual['image']), 'attr') ?>" alt="<?= esc($visual['alt'], 'attr') ?>" loading="lazy" width="<?= (int)$visual['width'] ?>" height="<?= (int)$visual['height'] ?>"><svg class="help-arrow" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path d="<?= esc($visual['arrow'], 'attr') ?>" /></svg></div><figcaption class="mt-3"><a class="d-inline-block mb-2" href="<?= esc(base_url($visual['image']), 'attr') ?>" target="_blank" rel="noopener">Buka screenshot ukuran penuh <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a><br><strong><?= esc($visual['title']) ?></strong><p class="mb-0 mt-2"><?= esc($visual['caption']) ?></p></figcaption></figure>
                            <?php endforeach ?>
                        </section><?php endif ?>
                        <?php if ($metrics): ?><section class="help-section" id="<?= esc($id, 'attr') ?>-analytics"><h3>Sumber data & cara perhitungan</h3><p class="text-muted">Penjelasan mengikuti implementasi aplikasi. Seluruh angka contoh bersifat sintetis.</p><dl class="help-metrics"><?php foreach ($metrics as $label => $explanation): ?><dt><?= esc($label) ?></dt><dd><?= esc($explanation) ?></dd><?php endforeach ?></dl></section><?php endif ?>
                        <section class="help-section" id="<?= esc($id, 'attr') ?>-faq"><h3>Tanya jawab</h3><details open class="help-detail"><summary class="fw-bold py-3"><?= esc($guide['question']) ?></summary><p class="mb-0"><?= esc($guide['answer']) ?></p></details></section>
                    </div>
                </article>
            <?php endforeach ?>
            </div>
        </main>
    </div>
</div>
