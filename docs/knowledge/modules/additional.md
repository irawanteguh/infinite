# Additional

[Welcomepage::index()](../../../app/Modules/Additional/Controllers/Welcomepage.php) merender `additional/welcomepage` dengan salam, tanggal, informasi organisasi, dan profil akun. Welcome tidak lagi menampilkan atau membaca riwayat aktivitas. Tabel Aktivitas saya beserta Timeline aktivitas dipindahkan ke [Profile Logs](profile.md) dengan tampilan yang sama. Welcome dapat dibuka setelah login dengan pengecualian grant katalog. Lihat [autentikasi](../authentication.md).

[ViewMDC::index() dan datamastermdc()](../../../app/Modules/Additional/Controllers/ViewMDC.php) memakai template blank dan [ViewMDCModel](../../../app/Modules/Additional/Models/ViewMDCModel.php) untuk membaca `dt01_ics_mdc` melalui koneksi default. Master yang bisa diedit berada di [ICS](ics.md). Akses pembaca mengikuti grant route modul. Cocokkan kapitalisasi class dan aset pada filesystem target.

Tampilan ada di [Views](../../../app/Modules/Additional/Views/), dengan [aset ViewMDC](../../../public/assets/js/additional/). Pemindahan aktivitas dari Welcome ke Profile Logs telah diperiksa melalui browser; akses ViewMDC tidak diuji ulang.

Heading dan deskripsi Welcome memakai tipografi dan ukuran minimum banner bersama. Panel tanggal tetap berada di sisi kanan pada layar lebar dan di bawah teks pada ponsel.

Referensi MDC menggunakan overlay pencarian layar penuh. Jika permintaan gagal, pesan menyarankan memuat ulang halaman.
