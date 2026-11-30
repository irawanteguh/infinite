# Tab

[Indeks](README.md)

Acuan tab adalah [REST API Collection](http://localhost/infinite/restapi/collection), khususnya tab konfigurasi request dan response. Gunakan struktur Bootstrap `ul.nav.nav-tabs.app-nav-tabs`, `li.nav-item`, dan tombol `nav-link`. Tab aktif memakai garis bawah teal dan teks tebal, dengan latar transparan. Definisi bersama tersedia di `public/assets/css/root/navigation-menu.css`.

Sertakan role tablist, tab, dan tabpanel, hubungan aria-controls/aria-labelledby, serta aria-selected sesuai pilihan. Tab bulan penilaian harian memakai panel tabel bersama yang diperbarui saat bulan dipilih. Navigasi keyboard memakai panah kiri/kanan, Home, dan End. Pada layar sempit, tab bulan membungkus mengikuti ruang tersedia.

[Sumber view Collection](../../app/Modules/Restapi/Views/v_collection.php) menjadi referensi markup.
