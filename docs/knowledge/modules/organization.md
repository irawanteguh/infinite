# Organization — unit dan kebijakan input indikator

Persetujuan Indikator memakai pemilih Periode pada toolbar bersama dan filter Semua, Submitted, Approve, serta Decline, dengan Submitted sebagai pilihan awal. Pengajuan Submitted dapat disetujui atau ditolak. Pengajuan yang sudah disetujui dapat ditolak melalui Actions → Decline. Perubahan status dibatasi organisasi dan group sesi.

| Route | Sumber |
| --- | --- |
| `organization/department` | [Department](../../../app/Modules/Organization/Controllers/Department.php) dan [DepartmentModel](../../../app/Modules/Organization/Models/DepartmentModel.php) mengelola master `dt01_gen_department_ms`, digunakan oleh HR, QI, Risk, dan laporan terkait. |
| `organization/appindikator` | [Appindikator](../../../app/Modules/Organization/Controllers/Appindikator.php) dan [AppindikatorModel](../../../app/Modules/Organization/Models/AppindikatorModel.php) menangani daftar/persetujuan indikator melalui `dt01_qi_indikator_hd`, master indikator, periode, dan tabel referensi. `updateapproval()` menyimpan status, pengguna, dan waktu persetujuan. |
| `organization/setting` | [Setting](../../../app/Modules/Organization/Controllers/Setting.php) dan [SettingModel](../../../app/Modules/Organization/Models/SettingModel.php) menangani pengaturan batas dan perpanjangan input; referensi `dt01_qi_input_setting` dan `dt01_qi_input_grant`. |

Model memakai koneksi CI4. Route mengikuti login/grant. [IndicatorDeadline](../../../app/Modules/Organization/Services/IndicatorDeadline.php) digunakan oleh workflow indikator [QI](qi.md). Master organisasi global berada di [Developer](developer.md). UI ada di [Views](../../../app/Modules/Organization/Views/) dan [aset Organization](../../../public/assets/js/organization/).

Status dan batas efektif di deployment serta cakupan per aksi persetujuan perlu dicek pada data dan controller terkait.

Query daftar Department dan pilihan kepala unit membind group dan organisasi dari sesi. Cakupan baca dirinci pada DepartmentModel.

Daftar Department dan Persetujuan Indikator memakai [pemuatan avatar bersama](../shared-components.md). Avatar bawaan tampil jika foto kepala unit, anggota tim, pembaru, atau pelaku persetujuan tidak tersedia.

Halaman Department memakai koneksi `tests`. Aksi **Tambah anggota** menyimpan relasi tambahan ke `dt01_gen_department_member` pada group dan organisasi sesi. Pilihan menampilkan pengguna aktif yang belum menjadi kepala atau anggota departemen tujuan. Daftar anggota menampilkan gabungan departemen utama dari `dt01_gen_user_data.department_id` dan relasi tambahan. Keanggotaan tambahan dipakai pada daftar Department. Cakupan izin modul dan pemetaan departemen utama HR tetap mengikuti aturan masing-masing.

Daftar departemen memakai `showDataLoading()` di `beforeSend`. Penyimpanan memakai `showActionLoading()`. Helper menutup loading saat request selesai. Refresh daftar menghancurkan instance DataTables sebelumnya sebelum mengisi ulang baris.

Command setup keanggotaan lama telah dihapus setelah deployment. Definisi tabel pada koneksi `tests` tetap tersedia melalui file migrasi. [Migrasi keanggotaan](../../../app/Modules/Organization/Database/2026-12-01-000001_CreateDepartmentMembers.php)
