# Infinite Spatial UI

[Komponen](README.md) · [dasar](foundations.md) · [audit](../audit/spatial-foundation.md)

## Audit warna

| Peran | Bukti dan nilai yang dipertahankan |
| --- | --- |
| Primer | button-theme.css mengatur --infinite-teal #087E82, hover #066B6E, soft #EAF6F4, soft hover #DCEFE9. |
| Sekunder | Bundle Metronic style.bundle.css memakai --bs-secondary #E4E6EF dan teks btn-secondary #3F4254. Jangan remap kelas ini. |
| Status | theme-palette.css memetakan info/sukses ke teal, perhatian ke #FFF4D6 dan #805800, gagal ke #FDE9E9 dan #A63C45. Header tabel #EFF7F5 dan #62858B. |
| Teks, permukaan, batas | Landing dan sign memakai ink #234A54, muted #526D75, putih dan border #DCE9E5. Keduanya memakai alias spatial bersama. |
| Kedalaman dan aksen | Fondasi banner #102C37, #12383F, mint #8ED6CD, salinan #CEE6E8 dan emas #BBA967 dari pusat diagram login. Gunakan campuran warna tersebut untuk kilau, bukan untuk status baru. |
| Identitas | Gunakan hanya [logo RSUD Pasar Minggu](../../public/assets/media/logos/rsudpasarminggu.png) pada landing, login, sidebar, header ponsel dan ikon tab. Infinite tetap menjadi nama aplikasi. Matriks Risk, simulasi dan grafik domain tetap di stylesheet sumber. Layout light aktif. Switch demo lama tidak memiliki implementasi tema dark lokal yang terverifikasi. |

## Bibliotek komponen dan gerak

[spatial.css](../../public/assets/css/root/spatial.css) melengkapi palette, compact-layout, typography dan navigation-menu. Pertahankan grid Bootstrap, gutter dan jarak 8/12/16/18/20 px. Poppins, fallback sans-serif. Skala isi 14, caption 12, tabel 13, h1/h2/h3 28/20/18 px, kecuali banner dan judul publik. Pisahkan radius kontrol, kartu dan dialog. Permukaan data, header utama (`#kt_header`), dan toolbar (`#kt_toolbar`) memakai latar solid. Header dan toolbar memakai `--sp-paper` agar konten di belakang tidak menembus saat digulir. Transparansi pada navigasi lain dan lapisan dekoratif mengikuti komponen masing-masing. Sediakan latar terbaca tanpa blur. Gunakan Bootstrap Icons yang tersedia dan ikon katalog dengan label.

- Header, sidebar, footer dan breadcrumb memakai wrapper Metronic. Breakpoint desktop 992 px, ponsel di bawah 768 px. Tombol, input, tab, dropdown, badge, alert, tabel, pagination, tooltip, popover dan modal mempertahankan kelas Bootstrap. Jangan menambah transform/overflow permanen pada wadah tabel.
- Gunakan focus-visible, label dan pesan tertulis. Baca [pesan](messages.md) dan [progres](report-progress.md). Skeleton hanya untuk ruang yang sedang dimuat, dekoratif dan disertai status. Jangan mengubah kosong menjadi nol.
- Gerak singkat untuk navigasi dan kontrol, tanpa gerak baris data. Gunakan spring ringan dan urutan muncul untuk launcher. Modal Bootstrap mengelola fokus. Pertahankan Escape dan kembalikan fokus ke pemicu. Jangan mengubah modal timeout menjadi dismissible.
- Landing dapat merespons pointer dan scroll biasa. Login memakai latar putih–mint tanpa panel teal gelap, partikel acak dan respons pointer pada panel visual. Respons hover kontrol tetap ringan. Hormati prefers-reduced-motion, pilihan jeda dan perangkat sentuh. Jangan mengirim input atau data internal ke scene.

## Scene publik

[Overlay pencarian](report-progress.md#pemuatan-dashboard) memakai komponen visual landing page dalam mode `loading`. Muat renderer hanya pada pencarian pertama. Posisi kamera tidak mengikuti guliran halaman di belakang overlay.

[View bersama](../../app/Modules/Auth/Views/spatial_scene.php) menyediakan ilustrasi SVG lokal, canvas dekoratif dan kontrol gerak di luar canvas. [Renderer](../../public/assets/js/auth/spatial-scene.js) membuat mesh lintasan tak berhingga dan partikel. Mode login menyebarkan partikel secara acak satu kali saat renderer dibuat, lalu menggerakkannya pada loop GPU yang sama. Mode landing dan loading mempertahankan lintasan partikelnya. Shader menggunakan normal, sudut pandang dan cahaya sintetis untuk kesan kaca berlapis dan garis metalik. Kamera mengubah orientasi dan perspektif, tanpa memindahkan kontrol DOM. Gunakan hanya warna dari token. Jangan memuat renderer dari glob js/root.

Pisahkan pemuatan tertunda, pembuatan buffer/program, perhitungan kamera, render, interaksi dan lifecycle. Buat resource saat terlihat, sesuaikan resolusi dengan ukuran dan kemampuan, jeda saat tab/scene tersembunyi. Pada kehilangan konteks tampilkan fallback, buat ulang sesudah pemulihan. Bersihkan observer, listener, RAF dan resource GPU saat keluar. Uji juga pemulihan dari BFCache, kegagalan skrip, layar kecil serta mode minim gerak. Sukses login hanya mengikuti responseCode 00.

Area konten (`#kt_content_container`) mengikuti latar default Metronic dari stylesheet framework. Shell tidak menambahkan gradasi teal pada latar halaman; header dan toolbar tetap putih solid.
