# Auth

[Auth](../../../app/Modules/Auth/Controllers/Auth.php) menangani landing dan login, POST `auth/signin` dan `auth/changepassword`, serta `auth/logout`. [SignModel](../../../app/Modules/Auth/Models/SignModel.php) membaca `dt01_gen_user_data` dan organisasi terkait di `dt01_gen_organization_ms` melalui model CI4. Akun aktif, pemeriksaan kredensial, dan scope perubahan password dibahas di [autentikasi](../authentication.md).

[Views](../../../app/Modules/Auth/Views/) memuat landing dan form login. [Modal](../../../app/Modules/Auth/Modal/) dan [aset auth](../../../public/assets/js/auth/) mencakup UI perubahan password. [HR](hr.md) menjadi titik masuk pengelolaan akun dan grant. [Developer](developer.md) memiliki master organisasi dan model penyimpanan User Log.

Pengecualian filter global untuk route auth dan pemeriksaan internal controller berlaku per aksi. Login, data akun deployment, dan masa sesi di web server belum diverifikasi.

Halaman `auth/login` menampilkan navigasi beranda di atas, form di tengah, dan bantuan akses di bagian bawah dalam satu kolom selebar maksimal 302 px. Isi username dan password, lalu pilih **Masuk ke workspace**. Tautan **Hubungi Administrator** tersedia di bagian bawah panel login. Di bawah 768 px, panel cerita disembunyikan dan kontrol form memakai tinggi minimal 44 px untuk layar sentuh.

Mulai lebar layar 1200 px, panel cerita dan panel login memakai pembagian 70% dan 30%. Pada lebar 992–1199 px, pembagiannya 58% dan 42%. Lebar maksimum area konten cerita sekitar 697 px dan diagram ekosistem sekitar 593 px. Judul panel menyesuaikan lebar layar pada rentang 26,4–38,2 px. Tinggi diagram 218–305 px mengikuti ukuran layar. Pusat ekosistem memakai emas #BBA967 dengan teks gelap untuk kontras terhadap banner teal.
