<?php
$profileSummary = $profileSummary ?? [];
$profileName = trim((string) session()->get('name')) ?: 'Pengguna';
$profileEmail = trim((string) session()->get('email'));
$profileOrganization = trim((string) session()->get('orgname')) ?: 'Organisasi belum tersedia';
?>
<section class="card profile-header mb-6" aria-labelledby="profile-header-title">
    <div class="card-body p-6 p-lg-8">
        <div class="d-flex flex-column flex-sm-row gap-6 align-items-start">
            <div class="symbol symbol-100px symbol-lg-150px flex-shrink-0">
                <img class="object-fit-cover" src="<?= esc(base_url('assets/media/avatars/' . app_avatar_file((string) session()->get('userid'))), 'attr') ?>" alt="Foto profil <?= esc($profileName, 'attr') ?>">
            </div>
            <div class="flex-grow-1 min-w-0 w-100">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-2">
                    <h1 id="profile-header-title" class="fs-2 fw-bold text-dark mb-0 text-break"><?= esc($profileName) ?></h1>
                    <span class="badge badge-light-success"><i class="bi bi-person-check me-1 text-reset" aria-hidden="true"></i>Sesi aktif</span>
                </div>
                <p class="text-muted mb-4">Profil akun dan jejak aktivitas Anda di Infinite.</p>
                <div class="d-flex flex-wrap gap-4 mb-5 text-gray-600">
                    <span class="text-break"><i class="bi bi-building me-2" aria-hidden="true"></i><?= esc($profileOrganization) ?></span>
                    <?php if ($profileEmail !== ''): ?><span class="text-break"><i class="bi bi-envelope me-2" aria-hidden="true"></i><?= esc($profileEmail) ?></span><?php endif ?>
                </div>
                <div class="d-flex flex-wrap gap-3">
                    <div class="border border-dashed rounded px-4 py-3"><strong class="d-block fs-3 text-primary"><?= isset($profileSummary['days']) ? (int) $profileSummary['days'] : '—' ?></strong><span class="text-muted fs-8">Hari beraktivitas · <?= \Modules\Developer\Models\UserActivityModel::RETENTION_DAYS ?> hari terakhir</span></div>
                    <div class="border border-dashed rounded px-4 py-3"><strong class="d-block fs-6 text-dark"><?= !empty($profileSummary['latest']) ? esc(\CodeIgniter\I18n\Time::parse($profileSummary['latest'], null, 'id')->toLocalizedString('dd MMM yyyy, HH:mm')) : '—' ?></strong><span class="text-muted fs-8">Aktivitas terakhir tercatat</span></div>
                </div>
            </div>
        </div>
    </div>
    <?php if (!empty($menuprofile)): ?>
        <nav class="px-6 px-lg-8 border-top" aria-label="Menu profil"><ul class="nav nav-tabs app-nav-tabs mb-0"><?= $menuprofile ?></ul></nav>
    <?php endif ?>
</section>
