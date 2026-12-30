# Pengembangan dan penelusuran masalah

## Titik awal lokal

Ikuti [AGENTS.md](../../AGENTS.md), [README proyek](../../README.md), dan kontrak runtime dari [Composer](../../composer.json). Proyek memakai document root `public/` dan memasang dependensi dengan `composer install`. Gunakan `env` sebagai template untuk konfigurasi lokal. Setup fitur memiliki command tersendiri di [app/Commands](../../app/Commands/), sehingga periksa command dan koneksi yang dipilih sebelum menjalankannya pada database yang dituju.

## Penelusuran berdasarkan gejala

| Gejala | Urutan penelusuran |
| --- | --- |
| HTTP 404 atau method salah | [Routing](routing.md), path dan kapitalisasi file/class, verb pada pemanggil JS |
| Menu hilang, redirect, atau 403 | [Autentikasi](authentication.md), katalog route, state grant pengguna, filter |
| Query kosong atau selisih laporan | [Database](database.md), scope tenant, grain dan [aturan laporan](business-rules.md), lalu kondisi data pada lingkungan yang berwenang |
| Tabel, modal, atau chart bermasalah | [Komponen bersama](shared-components.md), JS pemanggil, lalu panduan desain dan Testing Page |
| Pengiriman API gagal | [Integrasi](integrations.md), konfigurasi environment target, transport versus status HTTP, catatan bridging sesuai modul |

## Pemeriksaan yang tersedia

- `php tests/hr/access.php` memeriksa policy, penyimpanan grant, audit, dan scope dengan SQLite in-memory. [Sumber](../../tests/hr/access.php)
- `php tests/developer/module-sync.php` memeriksa katalog dan sinkronisasi menggunakan fixture dan SQLite in-memory. [Sumber](../../tests/developer/module-sync.php)
- `php tests/klaim/pending.php` memeriksa agregasi snapshot lewat fixture array. [Sumber](../../tests/klaim/pending.php)

Untuk perubahan fitur, cek sintaks PHP terkait, kontrak view/JS, serta flow HTTP sesuai ruang lingkup. SQLite di sini menguji jalur tertentu. Validasi query yang khusus MySQL perlu dilakukan pada lingkungan uji yang sesuai.

## Pemeliharaan knowledge base

Perbarui halaman modul jika controller, field, sumber data, atau workflow berubah. Perbarui halaman lintas modul ketika mekanisme bersama ikut berubah. Simpan rumus dan detail alur di satu rujukan pemilik, tambahkan tautan dari indeks, dan catat batas verifikasi. Setelah rename atau penambahan modul, periksa tautan serta daftar cakupan.

Jika pengguna meminta menambahkan atau memperbarui referensi proyek, sinkronkan [AGENTS.md proyek](../../AGENTS.md) dan dokumen terkait di `docs/` dalam satu perubahan. Gunakan halaman rujukan yang sudah ada jika cakupannya sesuai. Jika perlu membuat halaman baru, tambahkan tautannya ke indeks yang relevan.

Halaman Error 500 (`app/Views/errors/html/server_error.php`) melakukan retry otomatis setelah countdown 10 detik pada tab aktif. Tombol Try Again tetap tersedia. Retry menggunakan navigasi GET ke tujuan pemulihan existing, tanpa mengirim ulang formulir POST. Countdown dimulai ulang saat tab kembali aktif.

### Pembersihan file tidak terpakai

Audit statis 30 Desember 2026 memeriksa sumber aplikasi, aset CSS/JS lokal, dokumentasi, tes dan utilitas, dengan mengecualikan dependensi, aset generated, runtime, serta folder Database dari kandidat penghapusan. Tiga salinan toolbar UR (`_common copy.php`, `dashboard copy.php`, dan `dataeklaim copy.php`) dihapus karena tidak memiliki referensi dan loader toolbar memakai nama controller yang persis; versi tanpa akhiran copy tetap tersedia.

Aset detail UR dan tab Selisih Tarif tetap digunakan lewat pemetaan dinamis di template script/head. View Positif/Negatif dimuat dari gabungan nama view pada `v_tarif.php`. Toolbar/CSS Klaim yang identik tetap merupakan titik masuk halaman berbeda. Pada pemeriksaan awal, command modul lainnya, utilitas manual, dan preload framework dipertahankan; tidak adanya pemanggil literal bukan bukti tidak digunakan. Seluruh file Database tetap dipertahankan sesuai instruksi pengguna. Audit ini tidak membuktikan pemakaian pada server lain atau konfigurasi deployment di luar repositori. Tidak ada perubahan database atau FAQ.

Setelah pengguna menyatakan deployment produksi selesai, 10 wrapper setup skema dihapus: CA, PE, penilaian harian QI, anggota Department, User Log, serta Encounter/EOC/Location/Newborn/Organization SATUSEHAT. File Database tidak diubah atau dihapus. Command untuk pemeliharaan, impor, penyiapan master per organisasi, akun pengelola, tetap tersedia pada tahap tersebut; command fixture dan master Sandbox kemudian dihapus sesuai permintaan lanjutan pengguna. Referensi operasional di luar migrasi historis diperbarui agar tidak menyarankan command setup yang dihapus; teks dalam file Database tetap dipertahankan sesuai batas perubahan pengguna. Penghapusan wrapper tidak menjalankan perubahan database.

Pembersihan lanjutan menghapus dua command seed dummy PE/SKM serta dua command setup master Patient/Practitioner yang menyisipkan data Sandbox. Tidak ada referensi pemanggil yang ditemukan di sumber aplikasi, dokumentasi, tes, atau tools. Tersisa sembilan command untuk pemeliharaan, impor, penyiapan akun dan master kuesioner organisasi. Seluruh file Database tetap tersedia; data dummy yang sudah tersimpan tidak dihapus oleh pembersihan file ini.

File sementara dan wrapper command untuk pekerjaan sekali pakai dibersihkan setelah deployment/eksekusi sukses, hasil terverifikasi, dan pemeriksaan pemanggil memastikan file tidak lagi diperlukan. Rapikan referensinya pada saat penghapusan. Pertahankan kode aktif, command pemeliharaan/impor atau provisioning yang masih dipakai, dan semua file Database modul. Aturan ini tidak mengizinkan deployment, eksekusi produksi, atau rollback tanpa persetujuan yang berlaku.
