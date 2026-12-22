<div id="infinite-login" class="login-page">
    <main class="login-main">
        <header class="login-main-header">
            <a class="login-wordmark" href="<?= esc(base_url(), 'attr') ?>" aria-label="Beranda RSUD Pasar Minggu">
                <img src="<?= esc(base_url('assets/media/logos/rsudpasarminggu.png'), 'attr') ?>" width="182" height="40" alt="RSUD Pasar Minggu">
            </a>
            <a href="<?= base_url() ?>" class="login-back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Beranda</a>
        </header>
        <div class="login-card">
            <div class="login-heading">
                <h1>Selamat datang<br>kembali.</h1>
                <p>Masuk untuk melanjutkan pekerjaan Anda.</p>
            </div>
            <form class="form w-100" novalidate="novalidate" id="kt_sign_in_form" action="<?= site_url('auth/signin') ?>" method="post" aria-busy="false">
                <?= csrf_field() ?>
                <div class="login-field fv-row">
                    <label for="login-username" class="form-label">Username</label>
                    <input class="form-control" id="login-username" type="text" name="username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="next" required autofocus placeholder="Masukkan username">
                </div>
                <div class="login-field fv-row">
                    <label for="login-password" class="form-label">Password</label>
                    <div class="login-input">
                        <input class="form-control" id="login-password" type="password" name="password" autocomplete="current-password" enterkeyhint="go" required placeholder="Masukkan password">
                        <button type="button" id="login-toggle-password" class="login-password-toggle" aria-label="Tampilkan password" aria-controls="login-password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <button type="submit" id="kt_sign_in_submit" class="btn btn-primary w-100">
                    <span class="indicator-label">Masuk ke workspace <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                    <span class="indicator-progress" role="status">Memproses… <span class="spinner-border spinner-border-sm align-middle ms-2" aria-hidden="true"></span></span>
                </button>
                <p class="login-access-note"><i class="bi bi-shield-lock" aria-hidden="true"></i>Akses modul mengikuti akun dan organisasi Anda.</p>
            </form>
        </div>
        <footer class="login-footer">
            <div><span>Butuh bantuan akses?</span><a href="tel:+6281288646630">Hubungi Administrator</a></div>
            <small>&copy; <?= date('Y') ?> INFINITE</small>
        </footer>
    </main>

    <aside class="login-story" aria-labelledby="login-story-title">
        <div class="login-story-content">
            <p class="login-eyebrow">Infinite Intelligence Core</p>
            <?= view('Modules\Auth\Views\spatial_scene', ['scene' => 'core']) ?>
            <h2 id="login-story-title">Satu ruang kerja <em>terhubung.</em></h2>
            <p class="login-story-description">Mutu layanan, pengalaman pasien, klaim, dan integrasi data rumah sakit dalam satu platform.</p>
        </div>
    </aside>
</div>
