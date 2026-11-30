# Toolbar

[Indeks](README.md)

Toolbar berada di bagian atas template. Kelompok pertama berisi pemilih **Tahun** dan tombol **Impor**. Kelompok aksi berisi **Perbarui** dan **Cetak**. Pada layar kecil, kelompok tombol dapat turun ke baris berikutnya.

| Elemen | Kelas pada contoh |
| --- | --- |
| Kelompok tahun dan impor | ur-toolbar |
| Pemilih tahun | ur-toolbar-period dengan Select2 |
| Tombol Impor | btn btn-sm ur-toolbar-import |
| Kelompok aksi | module-toolbar-actions |
| Tombol Perbarui dan Cetak | btn btn-sm btn-light-primary ur-button |

Pada demo, pemilih tahun dan tombol Perbarui menerapkan filter. Cetak membuka dialog cetak ringkasan, dan Impor membuka modal informasi. Tombol modul memakai tindakan yang tersedia pada halaman tersebut.

[Partial toolbar contoh](../../app/Modules/Developer/toolbar/testingpage.php) · [Template toolbar](../../app/Views/template/toolbar.php) · [CSS toolbar UR](../../public/assets/css/ur/toolbar.css)

## Environment SATUSEHAT

Pilihan **Environment** selalu ditempatkan di toolbar halaman SATUSEHAT, sebelum tombol aksi. Gunakan label yang terhubung ke select dengan `form-select form-select-sm form-select-solid`, diinisialisasi Select2 tanpa pencarian (`minimumResultsForSearch: Infinity`, `width: 100%`) dalam wrapper `w-200px mw-100` dalam kelompok `module-toolbar-actions d-flex flex-wrap align-items-center gap-3`. Semua pencarian, preview, dan pengiriman memakai pilihan tunggal ini. Modal hanya menampilkan nama environment sebagai informasi, tanpa select tambahan. Minta pengguna memilih Environment sebelum membuka form atau menjalankan aksi; jangan mengalihkan environment secara otomatis. Nonaktifkan pilihan selama request berjalan. Environment tetap diverifikasi pada server sesuai scope organisasi. Contoh: toolbar dan form `satusehat/patient`.
