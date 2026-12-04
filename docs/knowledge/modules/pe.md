# PE — survei SKM, PREM, dan PROM

Instrumen PROM menyimpan pilihan layanan IGD, Rawat Jalan, dan Rawat Inap pada kolom `prom_services`. Form tambah/edit mewajibkan minimal satu layanan. Halaman kunjungan menampilkan semua layanan dan menonaktifkan layanan di luar konfigurasi dengan latar merah soft serta teks dan garis tepi merah. Satu layanan otomatis terpilih. Instrumen lama dengan konfigurasi null mendukung ketiga layanan sampai disunting.

Pada PROM, nomor rekam medis wajib diisi pada tahap Data Kunjungan Pasien untuk pengukuran T0 dan T1. Nomor disimpan sebagai teks agar angka nol di depan tetap dipertahankan.

- [Skm](../../../app/Modules/Pe/Controllers/Skm.php), [Prem](../../../app/Modules/Pe/Controllers/Prem.php), [Premgeneral](../../../app/Modules/Pe/Controllers/Premgeneral.php), dan [Prom](../../../app/Modules/Pe/Controllers/Prom.php) menyediakan form dan submit publik sesuai [Filters](../../../app/Config/Filters.php). `Skm::submitprem()` mendukung kelanjutan PREM dari SKM.
- [Masterqusioner](../../../app/Modules/Pe/Controllers/Masterqusioner.php) mengelola instrumen, domain, dan pertanyaan. Sumber konfigurasi ada di [Config](../../../app/Modules/Pe/Config/).
- [PremModel::storeResponse()](../../../app/Modules/Pe/Models/PremModel.php) memvalidasi pilihan dan menyimpan header/detail dalam transaksi. Model memakai `submission_key` untuk pengenalan kiriman dan memeriksa record aktif. PREM yang terhubung SKM memeriksa referensi SKM dalam scope instrumen.
- [Dashboard](../../../app/Modules/Pe/Controllers/Dashboard.php) menyediakan `pe/dashboard`, `annualreport`, dan `skmreport`. [DashboardModel](../../../app/Modules/Pe/Models/DashboardModel.php) menangani analytics, [SkmReportModel](../../../app/Modules/Pe/Models/SkmReportModel.php) menghitung laporan SKM. Dashboard dan master mengikuti login/grant.

Model memakai koneksi CI4. Tabel `dt01_pe_instrument_ms`, `dt01_pe_question_ms`, dan `dt01_pe_domain_ms` menjadi master. SKM/PREM/PROM masing-masing memakai pasangan `dt01_pe_*_response_hd` dan `dt01_pe_*_response_dt`. [Migrasi PE](../../../app/Modules/Pe/Database/) mendokumentasikan normalisasi dan status aktif. Query laporan memakai scope group/org dan respons aktif sesuai modelnya.

Kolom No. HP opsional tersedia pada tahap Data Responden SKM. Nilainya disimpan sebagai teks di header respons SKM, dengan `NULL` untuk isian kosong. Kolom ditambahkan melalui [migrasi No. HP SKM](../../../app/Modules/Pe/Database/2026-12-02-000001_AddSkmRespondentPhone.php) yang juga dijalankan oleh `php spark pe:setup`.

`SkmReportModel::report()` membentuk cohort dari tanggal submit SKM. PREM terkait mengikuti tanggal dan jenis layanan SKM. Tingkat kelengkapan adalah jumlah SKM unik yang memiliki PREM terkait dibagi jumlah SKM dalam cohort, dengan hasil null bila cohort kosong. Ringkasan skor memproses SKM skala 4 dan PREM skala 5 melalui `summarize()`.

UI dan PDF ada di [Views](../../../app/Modules/Pe/Views/), dengan [aset PE](../../../public/assets/js/pe/). Penerapan migrasi dan instrumen aktif tiap tenant serta submit publik aktual belum diverifikasi.

Penilaian per domain pada dashboard memiliki tab PREM dan PROM serta pilihan instrumen untuk menyaring tabel domain PROM.

Dashboard dan laporan tahunan menampilkan eksklusi perubahan PROM per instrumen, tahap, dan alasan. Hanya pasangan PRE–POST sesuai nomor rekam medis, instrumen, layanan, dan urutan waktu masuk analisis perubahan.

Tab domain PROM memilih instrumen pertama secara otomatis. Kolom Perubahan menampilkan rerata selisih skor domain POST–PRE pada pasangan valid yang sama dengan analisis perubahan PROM.

Dashboard PREM/PROM tersedia di pe/dashboardpremprom dengan filter, analisis berpasangan, eksklusi, dan laporan tahunan. pe/dashboard menampilkan SKM dan analisis masukan gabungan SKM/PREM. Kedua halaman mengikuti izin Dashboard PE yang sama.

Penilaian domain PREM ditampilkan sebagai kartu progress bar di kiri distribusi PREM. Panjang bar adalah rerata skor domain dibagi 5. Tabel domain berikutnya khusus PROM.

Kartu domain PREM, distribusi PREM, dan area pengalaman tampil dalam tiga kolom desktop. Area pengalaman memakai progress bar rerata skor dibagi 5, disertai jumlah jawaban dan persentase positif.

Tabel eksklusi dashboard menampilkan setiap pengisian dengan MR, nilai PRE atau POST, serta alasan eksklusi. Laporan tahunan mempertahankan ringkasan agregat tanpa MR.

Tren nilai bulanan PROM global dan per instrumen hanya menghitung respons yang terpilih sebagai pasangan valid. PRE dan POST mengikuti bulan pengisian masing-masing. Bulan tanpa nilai menggunakan null; statistik jumlah pengisian tetap mencakup eksklusi.

Kartu ringkasan nilai PREM/PROM di sebelah perubahan kondisi menampilkan rerata PRE dan POST pasangan PROM valid sesuai filter aktif.

Select instrumen domain PROM berada pada kartu filter tersendiri di atas kartu penilaian domain PROM.

### Formulir publik tanpa session

SKM, PREM, PROM, dan alias premgeneral menggunakan controller publik tanpa inisialisasi session login. Konteks kunjungan disimpan pada cache server per token acak selama 24 jam sejak penyimpanan terakhir, termasuk lanjutan SKM ke PREM. Token tidak memuat identitas responden; tenant tetap divalidasi terhadap konteks server. Formulir memerlukan cache persisten yang dapat ditulis (konfigurasi bawaan: file); cache yang dihapus mengharuskan pengisian dibuka ulang. Token formulir lama berbasis session tidak diteruskan. CSRF berbasis cookie, validasi jawaban, dan kunci idempotensi tetap digunakan. Endpoint publik tersebut dikecualikan dari pencatatan aktivitas session; halaman pengelolaan tetap mengikuti autentikasi existing.
