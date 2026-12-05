<div id="profile-logs">
    <header class="app-page-heading mb-5"><h2>Logs profil</h2><p>Riwayat aktivitas pribadi dan rincian aktivitas per tanggal.</p></header>
    <aside class="notice d-flex align-items-center bg-light-primary rounded border-primary border border-dashed p-4 mb-4" aria-label="Retensi aktivitas">
        <i class="bi bi-info-circle fs-3 text-primary me-3" aria-hidden="true"></i>
        <span>Riwayat aktivitas hanya menampilkan <strong><?= \Modules\Developer\Models\UserActivityModel::RETENTION_DAYS ?> hari terakhir</strong>.</span>
    </aside>
    <section id="profile-activity" class="activity-log row g-4 align-items-start" aria-labelledby="profile-activity-title">
        <div class="col-12 col-lg-8 activity-table-column">
            <div class="card profile-activity-card app-table-card">
                    <div class="card-header app-table-heading">
                        <div>
                            <h2 id="profile-activity-title" class="app-table-title">Aktivitas saya</h2>
                            <p class="app-table-description">Riwayat akun Anda di organisasi aktif selama <?= \Modules\Developer\Models\UserActivityModel::RETENTION_DAYS ?> hari terakhir.</p>
                        </div>
                    </div>
                <div class="card-body">
                    <?php if ($activity['message'] !== ''): ?>
                        <div class="alert alert-danger mb-0" role="alert">
                            <strong class="d-block"><i class="bi bi-exclamation-circle me-2" aria-hidden="true"></i>Gagal memuat</strong>
                            <?= esc($activity['message']) ?>
                        </div>
                    <?php elseif (!$activity['dailyActivities']): ?>
                        <p class="text-muted mb-0">Belum ada aktivitas.</p>
                    <?php else: ?>
                        <?= view('Modules\Developer\Views\_daily_activity_table', $activity + [
                            'headingId' => 'profile-activity-title',
                            'showUser' => false,
                        ]) ?>
                    <?php endif ?>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <section class="card profile-activity-card app-table-card" aria-labelledby="profile-activity-timeline-title">
                    <div class="card-header app-table-heading">
                        <div>
                            <h3 id="profile-activity-timeline-title" class="activity-timeline-title app-table-title">Timeline aktivitas</h3>
                            <p class="app-table-description">Rincian aktivitas akun Anda pada tanggal yang dipilih.</p>
                        </div>
                    </div>
                <div class="card-body">
                    <?php if ($activity['message'] !== ''): ?>
                        <div class="alert alert-danger mb-0" role="alert">
                            <strong class="d-block"><i class="bi bi-exclamation-circle me-2" aria-hidden="true"></i>Gagal memuat</strong>
                            <?= esc($activity['message']) ?>
                        </div>
                    <?php else: ?>
                        <div class="mt-3">
                            <?= view('Modules\Developer\Views\_activity_timeline', $activity + ['personalTimeline' => true]) ?>
                        </div>
                    <?php endif ?>
                </div>
            </section>
        </div>
    </section>
</div>
