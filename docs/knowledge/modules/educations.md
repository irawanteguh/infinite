# Educations

Route publik `GET /educations/mrmik` membuka [Mrmik::index()](../../../app/Modules/Educations/Controllers/Mrmik.php). [View](../../../app/Modules/Educations/Views/v_mrmik.php) menggunakan layout mandiri dan banner bersama. [Materi](../../../app/Modules/Educations/Config/MrmikMaterials.php) berisi 20 topik statis. Daftar isi menautkan empat kelompok materi pada halaman yang sama.

Halaman bisa dibuka lewat tautan langsung tanpa login, sesi, atau entri katalog. [Pengecualian filter](../../../app/Config/Filters.php) berlaku untuk path `educations/mrmik`. FAQ menyediakan tautan ke halaman publik ini.

[Stylesheet MRMIK](../../../public/assets/css/educations/mrmik.css) mengatur kartu satu kolom dan daftar isi responsif yang mengikuti guliran pada layar lebar.
