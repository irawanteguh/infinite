# Modal progres

[Indeks](README.md)

Untuk impor dan pembuatan laporan bertahap, gunakan SweetAlert dengan kelas **report-progress-popup**. Susun tahap di dalam **report-progress** dengan **report-progress-step** dan **report-progress-icon** pada tiap baris.

| Tahap | Tampilan |
| --- | --- |
| Menunggu | Titik dan garis penghubung berwarna lembut |
| Berjalan | Spinner teal, kelas **is-current**, dan atribut **aria-current="step"** |
| Selesai | Centang putih dengan latar teal dan kelas **is-complete** |

Jika progres dapat diukur, tambahkan **progress report-progress-meter** dengan **progress-bar** di dalamnya. Isi **aria-label** dan perbarui nilai **aria-valuenow** serta lebar batang bersamaan. Di UR, batang bergerak setelah server merespons setiap batch dan ringkasan menampilkan jumlah baris berhasil serta gagal. Pembuatan laporan indikator mutu mengikuti tahap dari server dan memakai daftar tahap.

Di Testing Page, buka **Status dan modal**, lalu klik **Buat laporan contoh** atau **Simulasi impor E-Klaim**. Kedua demo memakai timer lokal. Demo impor menampilkan batang 0–100% tanpa berkas atau penyimpanan data.

## Pemuatan dashboard

Untuk pencarian dan pembacaan data, gunakan `showDataLoading(judul, deskripsi, xhr)` di `beforeSend` jQuery. Contoh pada [Dashboard UR](../../public/assets/js/ur/dashboard.js) menampilkan **Menyiapkan dashboard UR** dan **Memuat ringkasan dan grafik E-Klaim.** Judul menjelaskan proses yang sedang berjalan. Hindari identitas dan isi data dalam label.

[Overlay pencarian](../../public/assets/css/root/data-loading.css) memakai lapisan transparan dengan blur ringan agar halaman tetap terlihat. Cahaya mint dan biru lembut mengelilingi animasi, dengan sorotan putih di belakang label. [Komponen landing page](../../app/Modules/Auth/Views/spatial_scene.php) menampilkan animasi 3D, orbit dan partikel tanpa tombol jeda, kartu, SweetAlert atau progress bar saat pencarian. Ilustrasi SVG tersedia ketika WebGL tidak aktif. Hormati pengaturan pengurangan gerak.

[Helper pemuatan](../../public/assets/js/root/loadingmessage.js) juga mendukung panggilan tepat sebelum `$.ajax()` pada modul lama. Overlay tetap terbuka saat ada pencarian aktif. Setelah semua permintaan berhasil, gagal, atau dibatalkan, halaman dapat digunakan kembali. Klik latar dan Escape tidak membatalkan pencarian. Untuk penyimpanan dan perubahan data, gunakan `showActionLoading()` agar progres tindakan tetap terpisah.

Untuk menguji tanpa data rumah sakit, buka **Developer → Testing Page → Status dan modal → Simulasi pencarian**. Simulasi lokal berlangsung lima detik. Proses pencarian di modul mengikuti durasi permintaan sebenarnya.

[CSS progres](../../public/assets/css/root/report-progress.css) · [Demo Testing Page](../../public/assets/js/developer/testingpage.js) · [Impor UR](../../public/assets/js/root/ur.js) · [Laporan indikator mutu](../../public/assets/js/qi/summaryreport.js)

## Konsistensi antarhalaman

Pola Data E-Klaim dan Review E-Klaim menjadi acuan bersama: pembacaan AJAX memanggil `showDataLoading(judul, deskripsi, xhr)` dalam `beforeSend`, termasuk filter, pagination yang mengambil data, dan grafik/tren. Navigasi GET menampilkan overlay bersama saat submit/navigasi dan memulihkannya pada pageshow/BFCache. Modal dengan data lokal langsung dibuka tanpa request atau loading buatan. Penyimpanan memakai `showActionLoading()` atau modal progres bertahap sesuai hasil server; kontrol dipulihkan pada sukses, gagal, dan penghentian.
