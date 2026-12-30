# Arsitektur aplikasi

## Runtime dan pemuatan kode

[composer.json](../../composer.json) mensyaratkan PHP `^7.4 || ^8.0`, CI4 `4.4.8`, dan mPDF `^8.2`. [composer.lock](../../composer.lock) mengunci CI4 ke `v4.4.8`. Dependensi pengembangan mencakup Faker, vfsStream, dan PHPUnit 9. CLI Phase 01 memakai PHP 7.4.27. Versi PHP web server bergantung deployment.

Titik masuk HTTP adalah [public/index.php](../../public/index.php), sedangkan CLI memakai [spark](../../spark). Target document root adalah `public/`. [Rewrite root](../../.htaccess) juga mendefinisikan pemasangan pada subpath /infinite/. Konfirmasi baseURL dan pemetaan server sebelum menjalankan. [Paths.php](../../app/Config/Paths.php) menunjuk lokasi aplikasi, framework, dan direktori kerja. Composer memetakan `App\\`, `Config\\`, dan `Modules\\`; [Autoload.php](../../app/Config/Autoload.php) memuat helper `url`, `form`, dan `system`. [env](../../env) merupakan template konfigurasi lokal.

## Alur tanggung jawab

1. [Routes.php](../../app/Config/Routes.php) mendefinisikan route eksplisit dan dispatcher HMVC. [Filters.php](../../app/Config/Filters.php) menentukan auth sebelum request serta User Activity dan Debug Toolbar sesudahnya. Lihat [routing](routing.md) untuk kontrak dispatcher.
2. [BaseController](../../app/Controllers/BaseController.php) membuka session dan membuat `Routingsystem` di constructor. Controller modul biasanya merender view melalui template bersama atau mengembalikan JSON lewat `response()`, lalu mendelegasikan query ke model. ClaimGuard memakai `ResourceController`. Import e-Klaim dan BAHV memiliki controller tingkat aplikasi.
3. Model CI4 memakai Query Builder atau SQL berparameter. Layanan yang punya domain khusus ditempatkan di modul, misalnya [EpisodeReview](../../app/Modules/Ur/Services/EpisodeReview.php) dan [StoredSummaryReport](../../app/Modules/Qi/Services/StoredSummaryReport.php). Direktori opsional mencakup `Config`, `Database`, `Modal`, `Toolbar`, `Pageheader`, `Services`, dan `Libraries`, dengan variasi kapitalisasi.
4. `Routingsystem::system()` menyusun data navigasi dari [Modelrouting](../../app/Models/Modelrouting.php). Session dan katalog modul mengendalikan akses halaman. Filter query menentukan data yang bisa dibaca atau diubah. Rujuk [autentikasi](authentication.md) dan [database](database.md).
5. View PHP memakai layout Metronic/Bootstrap, jQuery, dan AJAX. Penamaan aset lokal biasanya mengikuti modul/controller. Kontrak respons bervariasi. Contohnya `responseCode/responseDesc` pada beberapa master, `data/error/csrfHash` pada workspace SATUSEHAT, dan HTTP status dengan JSON pada ClaimGuard. Periksa konsumen JavaScript sebelum menyesuaikan respons. Template error berada di [app/Views/errors](../../app/Views/errors/).

## Proses operasional

[app/Commands](../../app/Commands/) berisi impor master wilayah, penyiapan akun/master kuesioner organisasi, sinkronisasi SKM, dan pemeliharaan. Wrapper migrasi deployment, command seed dummy, dan setup master Sandbox telah dihapus; file Database modul tetap dipertahankan. [PruneUserActivity](../../app/Commands/PruneUserActivity.php) menyediakan perintah pemeliharaan. Laporan QI punya penyimpanan hasil dan status progres di alur aplikasinya. Jadwal cron, worker, dan konfigurasi layanan di luar repositori belum diverifikasi.

## Peta direktori dan alur Phase 01

| Lokasi | Tanggung jawab |
| --- | --- |
| Root | Composer dan lock untuk dependency PHP, spark CLI, phpunit.xml.dist, template env, aturan rewrite dan Git. Tidak ditemukan manifest build Node di root. Jangan versi .env, vendor atau runtime. |
| app/Config, Controllers, Filters | Konfigurasi aplikasi dan grup DB, bootstrap, controller dasar, import bersama, kontrol akses dan pencatatan setelah request. |
| app/Modules, Models, Libraries, Helpers | Fitur per namespace, katalog bersama, otorisasi, navigasi, log, URL dan avatar. Tidak ada kebutuhan menambah lapisan entity untuk UI. |
| app/Views | template/head, layout aside atau blank, modal umum dan error. View isi ada pada modul. Beberapa halaman memiliki layout mandiri. |
| app/Commands, Database | Setup, sinkronisasi dan pemeliharaan. Skrip serta migrasi modul perlu review target sebelum dijalankan. |
| public/assets | routingsystem untuk bundle, plugins, media, favicon, document serta css/js per modul dan root. Browser memuat langsung. |
| writable, restapi-data | Runtime sesi, log, cache dan penyimpanan workspace. Jaga di luar akses publik. |
| tests, tools, docs | Tes CLI per domain, utilitas SATUSEHAT dan panduan terindeks. |

**Contoh baca**. GET developer/testingpage melewati AuthFilter, state HR dan katalog. Testingpage::index merender v_testingpage, lalu dashboard-light-aside. Routingsystem menyiapkan menu dan launcher dari Modelrouting::menu. Toolbar dan aset mengikuti segmen. initDataTable, chart dan kontrol demo beroperasi di browser.

**Contoh tulis**. Form login menyertakan csrf_field, sign.js menserialisasi form ke POST auth/signin. Controller memvalidasi input, SignModel memeriksa akun dan membaca organisasi. Hanya kode 00 menghasilkan sesi login baru di jalur ini. Kode 02 memakai URL akun nonaktif, 01 mengembalikan pesan. Login dan logout merekam aktivitas sendiri. Dashboard mengelola idle melalui sessiontimeout.js. Periksa aturan CSRF per aksi di [autentikasi](authentication.md).
