# Kartu tabel

[Indeks](README.md)

Setiap kartu tabel wajib memiliki judul dan deskripsi singkat yang terlihat pada header. Gunakan `app-table-title` dan `app-table-description` di dalam `app-table-heading`. Judul menyebut data yang ditampilkan, sedangkan deskripsi menjelaskan cakupan data atau tindakan yang tersedia.

Gunakan **app-table-card**, **app-table-heading**, **app-table-title**, **app-table-description**, dan **app-table-search**. Letakkan judul dan deskripsi di kiri serta pencarian di kanan. Pada ponsel, pencarian dapat memenuhi lebar kartu.

Semua tabel memakai kelas **fs-8 gy-2** pada tag `<table>` untuk ukuran teks dan jarak vertikal yang konsisten, termasuk tabel di modal dan tabel yang dibuat melalui JavaScript. Contoh tersedia pada tabel Testing Page. Helper `initDataTable()` juga menambahkan kedua kelas tersebut.

Header kartu memakai padding atas dan samping 24px, dengan jarak 20px menuju isi tabel. Isi kartu memakai padding samping dan bawah 24px. Pada layar hingga 575px, padding menjadi 16px. Judul dan deskripsi berada dalam satu pembungkus, dengan jarak 5px di atas deskripsi dan tanpa margin bawah. Gunakan aturan bersama di `table-card.css` agar header dan isi tabel sejajar.

- Header tabel memakai latar #EFF7F5 dan teks #62858B. Header dan sel angka serta kolom **Actions** rata kanan dengan **text-end**.
- Palet header diterapkan oleh selector bersama `.app-table-card table.table thead th`. Gunakan `card-header app-table-heading` dengan judul/deskripsi dalam satu pembungkus dan pencarian sebagai saudara pembungkus tersebut.
- Pada contoh dengan filter tahun, kolom **Bulan** cukup menampilkan nama bulan.
- Kolom **Actions** memakai **btn-group** dengan satu tombol dropdown dan menu **dropdown-menu-end**. **Detail** membuka modal baris, sedangkan **Salin** menyalin isi baris. Kolom aksi dikecualikan dari pencarian.
- Batasi scroll horizontal pada area tabel. Footer meletakkan jumlah baris dan pilihan ukuran halaman di kiri, lalu pagination di kanan.
- Pemilih jumlah baris memakai Select2 melalui helper bersama. Dropdown ditempelkan ke body, atau modal terdekat untuk tabel di modal, agar pilihan tampil utuh melewati batas kartu dan area scroll. Jangan menempatkan dropdown di dalam pembungkus scroll tabel.

Untuk inisialisasi manual, panggil **initDataTable()** dan tandai tabel dengan atribut **data-datatable="manual"**. Gunakan pesan kosong dari helper. Untuk tabel besar, pertahankan strategi pencarian dan pagination modul yang berlaku.

[CSS kartu tabel](../../public/assets/css/root/table-card.css) · [CSS header dan footer tabel](../../public/assets/css/root/table-header.css) · [Helper DataTables](../../public/assets/js/root/filterdatatables.js)

## Keselarasan header, body, dan footer

Kartu grafik dan tabel Summary memakai struktur kartu bersama yang sama. Header menggunakan `card-header app-table-heading` dengan satu pembungkus judul/deskripsi. Body memakai `card-body`. Gunakan padding horizontal 24 px pada desktop dan 16 px sampai lebar 575 px. Jarak header ke body 20 px; padding bawah body 24 px atau 16 px pada ponsel. Kartu ringkasan tanpa header memakai padding body penuh dengan ukuran yang sama.

Footer DataTables tetap berada dalam body sehingga mengikuti garis tepi isi, tanpa padding horizontal tambahan. Gunakan footer bawaan `initDataTable()`. Untuk header berwarna, pertahankan padding samping yang sama, tambahkan padding bawah setara padding atas, dan gunakan radius sudut atas kartu. Warna body mengikuti default.

Hindari aturan padding generik di stylesheet modul yang menduplikasi `table-card.css`, serta kelas utility padding yang menggeser salah satu bagian kartu.
