# PE — survei SKM, PREM, dan PROM

Pada tahap **Data Responden** SKM IGD, Rawat Jalan (RJ), dan Rawat Inap (RI), nama responden wajib diisi, maksimal 200 karakter. Form dan server menolak nama kosong atau hanya spasi sebelum melanjutkan maupun menyimpan jawaban. No. HP tetap opsional.

Di Master Kuesioner, buka **Edit instrumen** untuk PREM dan centang layanan pada **Gabungkan dengan SKM**. Migrasi [tautan PREM dan SKM](../../../app/Modules/Pe/Database/2026-12-21-000001_AddPremSkmServices.php), yang juga dijalankan oleh `php spark pe:setup`, menetapkan SKM IGD, RJ, dan RI ke `PREM_RS` yang sudah ada pada setiap organisasi. Setiap layanan hanya dapat dimiliki satu instrumen per group dan organisasi. Untuk memindahkan tautan, lepaskan dari instrumen lama lalu centang pada instrumen tujuan. Pengisian untuk layanan tanpa tautan selesai setelah SKM. Respons lama tetap memakai instrumen PREM yang tersimpan pada respons tersebut.

Instrumen PROM menyimpan pilihan layanan IGD, Rawat Jalan, dan Rawat Inap pada kolom `prom_services`. Form tambah/edit mewajibkan minimal satu layanan. Halaman kunjungan menampilkan semua layanan dan menonaktifkan layanan di luar konfigurasi dengan latar merah soft serta teks dan garis tepi merah. Satu layanan otomatis terpilih. Instrumen lama dengan konfigurasi null mendukung ketiga layanan sampai disunting.

Pada PROM, nomor rekam medis dan pilihan lantai 3–11 wajib diisi pada tahap Data Kunjungan Pasien untuk semua instrumen, layanan, serta pengukuran T0 dan T1. Nomor disimpan sebagai teks agar angka nol di depan tetap dipertahankan. [Migrasi lantai PROM](../../../app/Modules/Pe/Database/2026-12-21-000004_AddPromWardFloor.php) menambahkan `ward_floor` tanpa mengisi lantai pada respons lama.

- [Skm](../../../app/Modules/Pe/Controllers/Skm.php), [Prem](../../../app/Modules/Pe/Controllers/Prem.php), [Premgeneral](../../../app/Modules/Pe/Controllers/Premgeneral.php), dan [Prom](../../../app/Modules/Pe/Controllers/Prom.php) menyediakan form dan submit publik sesuai [Filters](../../../app/Config/Filters.php). `Skm::submitprem()` mendukung kelanjutan PREM dari SKM.
- [Masterqusioner](../../../app/Modules/Pe/Controllers/Masterqusioner.php) mengelola instrumen, domain, dan pertanyaan. Sumber konfigurasi ada di [Config](../../../app/Modules/Pe/Config/).
- [PremModel::storeResponse()](../../../app/Modules/Pe/Models/PremModel.php) memvalidasi pilihan dan menyimpan header/detail dalam transaksi. Model memakai `submission_key` untuk pengenalan kiriman dan memeriksa record aktif. PREM yang terhubung SKM memeriksa referensi SKM dalam scope instrumen.
- [Dashboard](../../../app/Modules/Pe/Controllers/Dashboard.php) menyediakan `pe/dashboard`, `annualreport`, dan `skmreport`. [DashboardModel](../../../app/Modules/Pe/Models/DashboardModel.php) menangani analytics, [SkmReportModel](../../../app/Modules/Pe/Models/SkmReportModel.php) menghitung laporan SKM. Dashboard dan master mengikuti login/grant.

Model memakai koneksi CI4. Tabel `dt01_pe_instrument_ms`, `dt01_pe_question_ms`, dan `dt01_pe_domain_ms` menjadi master. SKM/PREM/PROM masing-masing memakai pasangan `dt01_pe_*_response_hd` dan `dt01_pe_*_response_dt`. [Migrasi PE](../../../app/Modules/Pe/Database/) mendokumentasikan normalisasi dan status aktif. Query laporan memakai scope group/org dan respons aktif sesuai modelnya.

Perintah [`pe:purge-responses`](../../../app/Commands/PurgePeResponses.php) menampilkan jumlah transaksi SKM, PREM, dan PROM untuk satu group dan organisasi. Jalankan `php spark pe:purge-responses <group_id> <org_id>` untuk pratinjau. Setelah target diperiksa dan cadangan diverifikasi, tambahkan `--execute` untuk menghapus permanen semua respons aktif dan nonaktif pada cakupan itu, termasuk detail jawabannya. Perintah memakai database default aplikasi. Detail dihapus sebelum header, dengan header PREM dihapus sebelum SKM. Master instrumen, pertanyaan, dan domain tidak termasuk dalam cakupan.

Kolom No. HP opsional tersedia pada tahap Data Responden SKM. Nilainya disimpan sebagai teks di header respons SKM, dengan `NULL` untuk isian kosong. Kolom ditambahkan melalui [migrasi No. HP SKM](../../../app/Modules/Pe/Database/2026-12-02-000001_AddSkmRespondentPhone.php) yang juga dijalankan oleh `php spark pe:setup`.

Pada tahap Data Responden SKM Rawat Inap, responden wajib memilih lantai 3–11 selain kelas perawatan. [Migrasi lantai SKM](../../../app/Modules/Pe/Database/2026-12-21-000002_AddSkmWardFloor.php) menambahkan kolom `ward_floor` pada header SKM. Respons lama serta respons IGD dan Rawat Jalan dapat memiliki nilai `NULL`.

Bagian **Lantai pelayanan Rawat Inap** pada dashboard SKM dan PREM menampilkan rerata skor per lantai dari tertinggi ke terendah dan jumlah respons. Setiap respons yang dinilai berbobot sama. SKM memakai skala 1–4 dan PREM skala 1–5. PREM mengambil lantai dari respons SKM aktif yang terhubung melalui `skm_response_id` dalam group dan organisasi yang sama. Respons tanpa lantai tercatat dihitung terpisah.

**Kelengkapan PROM per lantai** menampilkan batang horizontal yang diurutkan berdasarkan jumlah pasangan lengkap. Rincian PRE, POST, dan pengisian tanpa pasangan dihitung pada lantai masing-masing tahap. Pasangan lengkap mengikuti pencocokan PROM yang sudah ada dan dihitung satu kali pada lantai PRE. Jumlah pasangan yang memiliki lantai PRE dan POST berbeda ditampilkan terpisah. Gunakan kolom Lantai dan Tahap pada tabel eksklusi untuk menelusuri pengisian yang belum berpasangan.

Setiap formulir PREM, termasuk lanjutan SKM, menampilkan **Yang paling membuat puas** dan **Yang perlu kami perbaiki** sebagai pertanyaan opsional bawaan. [Migrasi masukan PREM](../../../app/Modules/Pe/Database/2026-12-21-000003_AddPremFeedback.php) menyimpan keduanya di kolom terpisah. Dashboard PREM menampilkan dua word cloud sesuai periode dan layanan. Word cloud menghitung kata langsung dari masing-masing kolom jawaban sesuai periode dan layanan. Kata umum diabaikan, email dibuang, dan pengulangan kata dalam satu jawaban dihitung sekali. Maksimal 50 kata ditampilkan.

`SkmReportModel::report()` membentuk cohort dari tanggal submit SKM. PREM terkait mengikuti tanggal dan jenis layanan SKM. Tingkat kelengkapan adalah jumlah SKM unik yang memiliki PREM terkait dibagi jumlah SKM dalam cohort, dengan hasil null bila cohort kosong. Ringkasan skor memproses SKM skala 4 dan PREM skala 5 melalui `summarize()`.

UI dan PDF ada di [Views](../../../app/Modules/Pe/Views/), dengan [aset PE](../../../public/assets/js/pe/). Penerapan migrasi dan instrumen aktif tiap tenant serta submit publik aktual belum diverifikasi.

Penilaian per domain tersedia di dashboard PREM dan PROM masing-masing.

Dashboard dan laporan tahunan menampilkan eksklusi perubahan PROM per instrumen, tahap, dan alasan. Hanya pasangan PRE–POST sesuai nomor rekam medis, instrumen, layanan, dan urutan waktu masuk analisis perubahan.

Tabel domain PROM mencakup semua instrumen dalam layanan dan periode yang dipilih. Kolom Perubahan menampilkan rerata selisih skor domain POST–PRE pada pasangan valid yang sama dengan analisis perubahan PROM.

Semua dashboard memakai controller `Dashboard` di `pe/dashboard`, dengan tab SKM (default), PREM (`type=PREM`), dan PROM (`type=PROM`). Jenis di luar allowlist ditolak. Controller Dashboardpremprom dan Dashboardprom serta halaman lamanya dihapus. Dashboard PREM tersedia melalui tab PREM dengan pilihan Semua pelayanan, IGD, Rawat Jalan (RJ), dan Rawat Inap (RI). Ringkasan menampilkan jumlah respons dan rerata skor per layanan dari semua instrumen. Pilihan layanan memakai jenis pelayanan yang tersimpan pada respons dan mempertahankan periode. Skala dan cara agregasi mengikuti analitik PREM sebelumnya. Dashboard PROM pada tab PROM memakai pilihan layanan yang sama. Ringkasannya menampilkan jumlah respons, jumlah pasangan valid, dan rerata perubahan PRE–POST per layanan. Rincian memuat tren, analisis PRE–POST, domain, dan eksklusi. Laporan tahunan PE memakai `pe/dashboard/annualreport` dengan cakupan gabungan sebelumnya. Pergantian tab mempertahankan periode; filter tanggal, layanan, dan reset mempertahankan tab aktif. `pe/dashboard` menampilkan SKM dan analisis masukan gabungan SKM/PREM. Ketiga dashboard memakai grant Dashboard PE yang sama.

Penilaian domain PREM ditampilkan sebagai kartu progress bar di kiri distribusi PREM. Panjang bar adalah rerata skor domain dibagi 5. Tabel domain berikutnya khusus PROM.

Kartu domain PREM, distribusi PREM, dan area pengalaman tampil dalam tiga kolom desktop. Area pengalaman memakai progress bar rerata skor dibagi 5, disertai jumlah jawaban dan persentase positif.

Tabel eksklusi dashboard menampilkan setiap pengisian dengan MR, nilai PRE atau POST, serta alasan eksklusi. Laporan tahunan mempertahankan ringkasan agregat tanpa MR.

Tren nilai bulanan PROM global dan per instrumen hanya menghitung respons yang terpilih sebagai pasangan valid. PRE dan POST mengikuti bulan pengisian masing-masing. Bulan tanpa nilai menggunakan null; statistik jumlah pengisian tetap mencakup eksklusi.

Kartu ringkasan nilai PROM di sebelah perubahan kondisi menampilkan rerata PRE dan POST pasangan PROM valid sesuai filter aktif.

### Formulir publik tanpa session

SKM, PREM, PROM, dan alias premgeneral menggunakan controller publik tanpa inisialisasi session login. Konteks kunjungan disimpan pada cache server per token acak selama 24 jam sejak penyimpanan terakhir, termasuk lanjutan SKM ke PREM. Token tidak memuat identitas responden; tenant tetap divalidasi terhadap konteks server. Formulir memerlukan cache persisten yang dapat ditulis (konfigurasi bawaan: file); cache yang dihapus mengharuskan pengisian dibuka ulang. Token formulir lama berbasis session tidak diteruskan. CSRF berbasis cookie, validasi jawaban, dan kunci idempotensi tetap digunakan. Endpoint publik tersebut dikecualikan dari pencatatan aktivitas session; halaman pengelolaan tetap mengikuti autentikasi existing.

Pembersihan katalog pascakonsolidasi: entri `dashboardprom` beserta grant aksesnya telah dihapus; `dashboardpremprom` tidak ditemukan di katalog aktif saat pemeriksaan. Modul `pe/dashboard` tetap dipertahankan. Riwayat audit akses tidak dihapus.

Form publik SKM, PREM, dan PROM memakai konteks pengisian acak di cache selama 24 jam, terpisah dari sesi login. CSRF berbasis cookie tetap diverifikasi pada visit dan submit. Setelah visit, redirect 303 memakai `withCookies()` agar cookie CSRF hasil regenerasi ikut terkirim sebelum halaman kuesioner dibuka. Cookie yang tertinggal menyebabkan token halaman berikutnya tidak cocok dan pesan Token keamanan berakhir. Uji regresi sintetis tersedia melalui `php tests/pe/public-csrf.php` tanpa database atau sesi login.

SKM melewati tahap Periksa jawaban Anda: bagian pertanyaan terakhir menyediakan tombol **Simpan dan lanjutkan**, memvalidasi seluruh jawaban lalu mengirim SKM. Respons sukses dengan `nextHtml` langsung mengganti form dengan PREM terhubung menggunakan alur inline yang sama. Tanpa tautan PREM, halaman selesai SKM tetap berlaku. Review akhir PREM/PROM tidak berubah. Draft SKM lama yang berada pada tahap review dikembalikan ke bagian pertanyaan terakhir tanpa pengiriman otomatis; pencegahan submit ganda dan pemulihan error tetap berlaku.

Progres SKM dengan PREM terhubung memakai total gabungan pertanyaan aktif kedua instrumen. Pada tahap PREM, jumlah jawaban SKM tersimpan menjadi offset progres; jawaban PREM yang dipulihkan dari draft ikut dihitung. Sidebar menampilkan nama domain PREM dari pertanyaan instrumen terhubung sejak tahap SKM, dikelompokkan menurut domain_id sesuai urutan pertanyaan. Domain SKM tersimpan tetap ditampilkan dengan tanda terisi saat masuk PREM; nomor domain berlanjut, sedangkan indeks navigasi form tetap lokal per instrumen. Domain mendatang belum interaktif sampai SKM tersimpan. Review akhir PREM memuat ringkasan SKM tersimpan (pertanyaan, nilai, label pilihan, dan saran) sebelum jawaban PREM. Data SKM diambil melalui responseDetails hanya setelah verifikasi token sumber, instrumen, group dan organisasi. Teks di-escape pada view, dan tidak dikirim kembali sebagai input jawaban PREM. Penyimpanan, token dan grain respons tidak berubah. PREM mandiri, PROM, dan SKM tanpa tautan mempertahankan cakupan progres masing-masing. Uji rendering sintetis: `php tests/pe/combined-survey.php`.
