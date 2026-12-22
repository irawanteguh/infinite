<?php $launcherItems = $routingData['launcher'] ?? []; ?>
<div class="modal fade" id="spatial-launcher" tabindex="-1" aria-labelledby="launcher-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 id="launcher-title" class="modal-title">Modul Infinite</h2>
                    <p class="mb-0">Buka ruang kerja yang tersedia untuk akun Anda.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup pemilih modul"></button>
            </div>
            <div class="launcher-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" aria-label="Cari modul atau kelompok" placeholder="Cari modul atau kelompok" autocomplete="off" aria-controls="launcher-grid">
                <span role="status" aria-atomic="true"><?= count($launcherItems) ?> modul</span>
            </div>
            <div class="modal-body">
                <nav id="launcher-grid" aria-label="Modul tersedia">
                    <?php foreach ($launcherItems as $item): ?>
                        <a class="launcher-tile" href="<?= esc($item['url'], 'attr') ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>>
                            <span class="launcher-icon"><i class="<?= esc($item['icon'], 'attr') ?>" aria-hidden="true"></i></span>
                            <span><strong><?= esc($item['name']) ?></strong><small><?= esc($item['group']) ?></small></span>
                            <?php if ($item['active']): ?><i class="bi bi-check-circle-fill" aria-hidden="true"></i><?php endif ?>
                        </a>
                    <?php endforeach ?>
                </nav>
                <p class="alert alert-warning mb-0" data-launcher-empty <?= $launcherItems ? 'hidden' : '' ?>>
                    <?= $launcherItems ? 'Modul tidak ditemukan. Coba kata lain.' : 'Belum ada modul untuk akun ini. Hubungi administrator organisasi.' ?>
                </p>
            </div>
        </div>
    </div>
</div>
