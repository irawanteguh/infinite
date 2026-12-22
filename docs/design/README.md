# Panduan desain Infinite

[Infinite Spatial UI](spatial-ui.md) menghubungkan token warna, layout, animasi, launcher dan scene 3D dengan komponen berikut.

[Developer → Testing Page](http://localhost/infinite/developer/testingpage) adalah acuan visual komponen. Halaman ini memakai data dummy lokal agar tampilan dan interaksi bisa ditinjau tanpa model data modul.

Sebelum membuat atau mengubah tampilan, buka halaman tersebut dan periksa contoh komponen yang relevan beserta interaksinya. Cocokkan susunan kartu, judul dan deskripsi, palet, spacing, tabel, grafik, form, modal, serta status pemuatan dan beforeSend. Periksa perilaku desktop dan ponsel sesuai ruang lingkup perubahan.

Telusuri view, CSS, dan JavaScript demo melalui tautan di bawah untuk menemukan markup, konfigurasi, dan helper bersama yang dipakai contoh. Untuk AJAX, ikuti pola pemuatan pada [panduan modal progres](report-progress.md). Jika halaman tidak dapat diakses, gunakan sumber demo sebagai rujukan dan cantumkan batas verifikasi browser dalam laporan pekerjaan.

| Panduan | Cakupan |
| --- | --- |
| [Dasar tampilan](foundations.md) | Layout, palet, tipografi, input, select, checkbox, button, ringkasan, status, dan modal |
| [Tab](tabs.md) | Tab garis bawah teal seperti REST API Collection |
| [Toolbar](toolbar.md) | Tahun, Impor, Perbarui, dan Cetak |
| [Kartu filter](filter-card.md) | Select2, pemilih tanggal, filter status mengacu PE Master Kuesioner, dan pesan cakupan |
| [Kartu tabel](table-card.md) | Header, pencarian, pagination, dan dropdown Actions |
| [Grafik dan word cloud](charts.md) | Batang bertumpuk, garis, garis acuan, donut, peringkat, dan word cloud |
| [Pemuatan dan progres](report-progress.md) | Pencarian layar penuh, tahap pembuatan laporan, progres impor, dan ringkasan hasil |
| [Pesan dan status](messages.md) | Message informasi, berhasil, gagal, data kosong, dan memuat |
| [Pemeriksaan perubahan](review-checklist.md) | Layout, interaksi, dan cakupan data |

Saat menerapkan pola ke modul, gunakan komponen bersama dan pertahankan arti data, aturan filter, serta perilaku modul yang berlaku.

[View Testing Page](../../app/Modules/Developer/Views/v_testingpage.php) · [Toolbar demo](../../app/Modules/Developer/toolbar/testingpage.php) · [CSS demo](../../public/assets/css/developer/testingpage.css) · [JavaScript demo](../../public/assets/js/developer/testingpage.js)
