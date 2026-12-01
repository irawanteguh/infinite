# Kartu filter

[Indeks](README.md)

Setiap kartu filter wajib memiliki judul dan deskripsi singkat yang terlihat dalam `app-filter-heading`. Judul menyebut fungsi filter, sedangkan deskripsi menjelaskan cakupan atau pengaruh pilihannya. Hubungkan kartu dengan judul melalui `aria-labelledby`.

Gunakan **app-filter-card** sebagai pembungkus, **app-filter-heading** untuk judul dan deskripsi, **app-filter-fields** untuk kontrol, serta **app-filter-scope** untuk pesan cakupan atau validasi. Letakkan label di atas kontrol. Pada layar sempit, kontrol turun ke baris berikutnya.

Testing Page memakai **Jenis layanan** dengan Select2, **Dari tanggal**, **Sampai tanggal**, serta tombol **Terapkan** dan **Atur ulang**. Pilihan tahun berada di toolbar. Rentang tanggal demo mengambil seluruh bulan yang bersinggungan. Rentang terbalik memunculkan pesan merah dan mempertahankan hasil terakhir. Periode tanpa data menampilkan pesan kuning.

Acuan filter status adalah komponen **Filter pertanyaan** pada [PE Master Kuesioner](http://localhost/infinite/pe/masterqusioner), dengan sumber markup di `app/Modules/Pe/Views/v_masterqusioner.php`. Testing Page mengikuti komponen ini. Untuk filter status, kelompokkan tombol **Semua**, **Aktif**, dan **Nonaktif** dalam grup **app-filter-options** di dalam **app-filter-fields**. Gunakan **btn btn-sm app-filter-option** untuk setiap tombol. Pilihan aktif memakai latar teal dan teks putih, sedangkan pilihan lain memakai latar transparan dalam grup berwarna lembut melalui CSS bersama. Lebar grup mengikuti isi dan tombol dapat turun baris saat ruang sempit. Terapkan pilihan langsung, tandai tombol aktif dengan **aria-pressed**, dan tampilkan jumlah hasil di **app-filter-scope**. Di Testing Page, pilihan status langsung memperbarui jumlah pertanyaan dummy di pesan cakupan. Filter status ini bekerja secara independen dari filter tanggal dan layanan.

Saat pola ini dipakai di modul, jelaskan cakupan filter dan pertahankan nama field, pilihan, serta kriteria modul. Gunakan cakupan filter yang konsisten pada ringkasan, grafik, dan tabel.

[CSS kartu filter](../../public/assets/css/root/filter-card.css) · [Tema kontrol](../../public/assets/css/root/select-theme.css) · [Pemilih tanggal](../../public/assets/js/root/datepicker.js)

Untuk navigasi antarbagiannya seperti Navigasi ringkasan QI, gunakan tautan app-filter-option dengan aria-current="location" pada tujuan aktif. Gunakan aria-pressed untuk tombol filter. Kedua penanda memakai palet aktif bersama.

Pada Select2 single dengan opsi hapus pilihan, tombol X diletakkan rata kanan dengan inset 10 px dan terpusat vertikal, terpisah dari panjang label pilihan. Saat X tersedia, panah dropdown disembunyikan agar kontrol tidak bertumpuk. Aturan bersama di select-theme.css berlaku pada app-filter-card. Sediakan opsi kosong agar pilihan dapat dikembalikan ke Semua.
