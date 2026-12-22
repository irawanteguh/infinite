<?php $userAvatar = base_url('assets/media/avatars/' . app_avatar_file(session()->get('userid'))); ?>
<div class="dropdown d-flex align-items-center ms-2" id="kt_header_user_menu_toggle">
    <button class="shell-account" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
        <img src="<?= esc($userAvatar, 'attr') ?>" width="36" height="36" alt="">
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end shell-panel p-3">
        <div class="shell-identity">
            <img src="<?= esc($userAvatar, 'attr') ?>" width="42" height="42" alt="">
            <div>
                <strong><?= esc((string) session('name')) ?></strong>
                <small><?= esc((string) session('orgname')) ?></small>
            </div>
        </div>
        <?php if ($menuprofile !== ''): ?>
            <nav aria-label="Profil saya"><ul class="nav flex-column"><?= $menuprofile ?></ul></nav>
        <?php endif; ?>
        <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#modal_change_password">
            <i class="bi bi-key" aria-hidden="true"></i>Ganti Password
        </button>
        <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#modal_logout">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>Keluar
        </button>
    </div>
</div>
