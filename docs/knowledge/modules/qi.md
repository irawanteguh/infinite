# QI — indikator dan laporan mutu

Rumus Achievement, aturan denominator nol, perbandingan target, dan contoh Status Capaian detail Indikator Unit tersedia pada [referensi perhitungan](../business-rules.md#achievement-dan-status-capaian-pada-detail-indikator-unit).

Tabel Detail indikator per departemen pada Summary dan Summary Departemen memakai kolom Periode terisi untuk jumlah penilaian terhadap jumlah periode yang diharapkan. Progress memakai merah soft saat capaian belum memenuhi target dan teal saat target terpenuhi. Penentuan warna mengikuti arah target serta progress terhadap target pada baris yang sama.

Summary Departemen menyembunyikan Kepatuhan ketepatan waktu unit. Tren bulanan memakai satu seri per indikator unit dengan Jan–Des dan null untuk bulan tanpa penilaian. Peringkat mengurutkan seluruh indikator unit menurut persentase penilaian yang memenuhi target, dengan enam indikator per halaman dan navigasi nomor halaman, Sebelumnya, serta Berikutnya bertema teal. Pilihan unit/periode mengembalikan peringkat ke halaman pertama. Status pengisian penilaian indikator memuat semua indikator dan seluruh periode sesuai frekuensi, termasuk indikator yang sudah lengkap. Badge status tabel menghitung hanya periode yang sudah memasuki waktu penilaian dan belum diisi. Klik badge untuk membuka seluruh periode. Modal memakai tanggal dan ikon ringkas dengan legenda status serta tooltip tanggal lengkap. Periode terisi memakai checklist teal, belum diisi merah soft, dan periode mendatang kuning soft. Periode terisi berarti numerator dan denominator tersedia. Waktu pengisian dimulai pada tanggal terkait untuk Harian atau awal bulan pelaporan untuk frekuensi lain, memakai Asia/Jakarta. Agregat tetap memakai seluruh unit dalam organisasi untuk perbandingan. Filter detail Semua/Tercapai/Tidak tercapai mengikuti progress capaian terhadap target yang ditampilkan pada baris. Indikator tanpa capaian ditampilkan pada Semua.

Halaman `qi/summarydept` memakai tampilan Summary dengan pilihan Departemen pada toolbar. Daftar pilihan memuat departemen utama, keanggotaan tambahan pada `dt01_gen_department_member`, dan departemen yang dikepalai pengguna aktif dalam group/organisasi sesi. Departemen harus aktif. Setiap request memvalidasi pilihan terhadap penugasan akun. Ringkasan, tren, ketepatan waktu, keterlambatan, dan Compare hanya mengambil unit terpilih. Pengguna tanpa departemen valid mendapat data kosong. Katalog modul memakai entri tersendiri Summary Departemen dan grant mengikuti pengaturan akses modul existing.

Summary, detail per departemen, agregat, tren, keterlambatan, perbandingan periode, dan laporan memakai pengajuan dengan `active=1` serta `status_id=1` (Approve), dengan master indikator aktif. Pengajuan Submitted, Decline, dan nonaktif dikeluarkan dari perhitungan. Perubahan status pengajuan ikut mengubah revisi visibilitas PDF tersimpan.

Halaman Indikator Unit menyediakan pemilih Departemen pada kartu filter bersama status persetujuan, dengan pilihan Semua departemen dan unit yang dapat diakses sebagai kepala unit, PIC, atau anggota tambahan aktif dalam organisasi yang sama. Anggota tambahan aktif dapat membaca serta mengisi penilaian unitnya selama jadwal pengisian mengizinkan. Tambah indikator tersedia bagi kepala departemen dan anggota departemen utama maupun tambahan yang aktif dalam group/organisasi yang sama. Aksi pengelolaan pengajuan existing dan PIC tetap mengikuti penugasan kepala unit/PIC. Filter Semua, Pending, Approve, dan Decline mengikuti status persetujuan, dengan Approve sebagai pilihan awal. Jumlah hasil mengikuti periode, departemen, dan status terpilih. Ringkasan Achievement dan jumlah Indicator selalu memakai indikator Approve pada periode serta departemen terpilih. Jika tidak ada indikator Approve, ringkasan menampilkan nol. Warna Achievement memakai palet status bersama.

Banner Master Indikator mengikuti posisi kiri atas dengan pembungkus `app-banner-heading`. Header tabel mengikuti variabel palet kartu tabel bersama.

| Alur | Titik masuk |
| --- | --- |
| Definisi dan periode | [Masterindikator](../../../app/Modules/Qi/Controllers/Masterindikator.php) dan [Periodepelaporan](../../../app/Modules/Qi/Controllers/Periodepelaporan.php) mengelola definisi, periode, dan tim periode. |
| Indikator unit | [Indikatorunit](../../../app/Modules/Qi/Controllers/Indikatorunit.php) menangani pengajuan, PIC, input bulanan, lampiran, dan data tim. [IndikatorunitModel](../../../app/Modules/Qi/Models/IndikatorunitModel.php) memeriksa hubungan pengguna dengan indikator/unit. Pengaturan tenggat dan approval ada di [Organization](organization.md). |
| Pemantauan | [Summary](../../../app/Modules/Qi/Controllers/Summary.php) dan [Summarycompare](../../../app/Modules/Qi/Controllers/Summarycompare.php) menggunakan [SummaryModel](../../../app/Modules/Qi/Models/SummaryModel.php) untuk ringkasan, tren, dan pembandingan periode. |
| Tindak lanjut | [Fishbone](../../../app/Modules/Qi/Controllers/Fishbone.php) dan [Pdsa](../../../app/Modules/Qi/Controllers/Pdsa.php) menangani analisis penyebab dan siklus perbaikan. |
| Laporan | [Summaryreport](../../../app/Modules/Qi/Controllers/Summaryreport.php) menyediakan `periods`, `generate`, `progress`, dan `viewreport`. [SummaryreportModel](../../../app/Modules/Qi/Models/SummaryreportModel.php) memasok data, [StoredSummaryReport](../../../app/Modules/Qi/Services/StoredSummaryReport.php) menyimpan hasil menurut group/org/periode, dan mPDF merender PDF. |

Model memakai grup default. Tabel utama `dt01_qi_indikator_ms`, `dt01_qi_indikator_hd`, `dt01_qi_indikator_it`, `dt01_qi_periode_mutu`, `dt01_qi_komite_mutu_hd`, tabel Fishbone/PDSA, dan master department. Route `qi/<controller>` mengikuti login/grant. Cakupan group/org dan unit/PIC bergantung aksi. Rumus ringkasan ada di [aturan bisnis](../business-rules.md).

[Views](../../../app/Modules/Qi/Views/), [aset QI](../../../public/assets/js/qi/), dan direktori pendukung `Modal`, `Toolbar`, `Team`, `Progress` memuat form serta tampilan laporan. Target aktif, isi periode dan kecocokan hasil PDF dengan data deployment belum diverifikasi.

Master Indikator memakai banner Betawi dan kartu tabel bersama, pencarian, serta toolbar Tambah indikator/Perbarui. Pengambilan data memakai `showDataLoading()` di `beforeSend`. Penyimpanan dan perubahan status memakai `showActionLoading()`. Form mencegah submit berulang dan tabel ditandai manual untuk inisialisasi DataTables. File UI terkait berada di view, Modal, Toolbar, CSS, dan JS masterindikator.

Summary memakai banner modul bersama dan kartu tabel untuk rincian. Pemuatan periode memakai showDataLoading sebelum AJAX, dengan hasil dan pesan gagal ditampilkan setelah overlay pencarian tertutup.

Kartu Summary mengikuti kartu total teal muda dan rincian putih pada Testing Page. Tren memakai garis Jan–Des. Dimensi mutu ditampilkan sebagai batang horizontal. Peringkat menampilkan enam departemen dengan ketercapaian tertinggi, dengan seluruh departemen tetap tersedia pada tabel detail. Warna batang memakai teal tanpa klasifikasi ambang tambahan.

Layout Summary menempatkan tren bulanan selebar halaman. Grafik dimensi mutu dan peringkat departemen berdampingan dengan lebar setengah pada desktop, serta bertumpuk pada ponsel. Kartu jenis indikator memakai ikon teal soft dan hierarki judul/deskripsi bersama.

Grafik dimensi dan peringkat departemen memakai daftar progress bar seperti Grafik peringkat Testing Page. Nilai dan panjang batang menunjukkan persentase ketercapaian target pada skala 0–100%, dengan urutan terbesar terlebih dahulu. Keterangan per departemen memuat jumlah indikator yang sudah dinilai.

Tren ketercapaian bulanan mengikuti grafik garis Testing Page dengan tinggi 320 px, seri teal dan teal muda, garis lurus, marker, grid putus-putus, legenda di atas, dan tooltip bersama.

Header tabel keterlambatan memakai satu judul dan paragraf deskripsi dalam pembungkus bersama. Paragraf dikenali helper DataTables sehingga deskripsi generik tidak ditambahkan.

Header tabel agregat dan detail memakai paragraf deskripsi agar helper tabel tidak menambahkan deskripsi generik. Navigasi bagian Summary memakai tombol tautan berikon yang membungkus mengikuti lebar layar.

Navigasi bagian Summary memakai pembungkus dan tombol seperti Filter pertanyaan Testing Page. Tautan menuju bagian halaman tetap tersedia dan tombol membungkus pada layar sempit.

Tipografi Summary menggunakan Poppins sesuai template dan Testing Page, dengan judul kartu semibold. Grafik tren memakai font Poppins yang sama.

Pengantar agregat memakai card informasi alert-info dengan penjelasan cakupan seluruh unit. Pemilihan Global, Mutu Nasional, dan Prioritas Rumah Sakit menggunakan markup Filter pertanyaan Testing Page berupa app-filter-card, app-filter-fields, app-filter-options, dan tombol btn btn-sm btn-light-primary. Atribut aria-pressed mengikuti pilihan aktif.

Filter jenis agregat mengikuti struktur lengkap Filter pertanyaan Testing Page, dengan heading, bidang tombol, dan status pilihan. Klik tombol menampilkan panel terkait, memperbarui aria-pressed dan status, lalu menyesuaikan lebar DataTables yang menjadi terlihat.

Card navigasi bagian memiliki judul Navigasi ringkasan dan deskripsi tujuan tautan, mengikuti app-filter-heading pada Testing Page.

Tabel Master Indikator menampilkan tujuh kolom tanpa kolom Status. Nama indikator ditonjolkan, dimensi dan jenis memakai badge, serta numerator dan denominator dipisahkan dalam satu kolom. Perubahan status tersedia melalui menu Actions.

Kartu Indikator Unit memakai judul “Indikator mutu unit” dan deskripsi target, capaian, status persetujuan, serta PIC per departemen. Header mengikuti app-table-heading dengan judul dan paragraf dalam satu pembungkus serta pencarian di kanan.

Penilaian unit mengikuti frekuensi pada master. Harian memakai tanggal sesuai tahun periode, Bulanan 12 periode, Triwulanan 4 periode, Semester 2 periode, dan Tahunan 1 periode. Periode nonbulanan disimpan pada bulan akhir periodenya. Frekuensi di luar daftar tersebut menampilkan peringatan dan menutup input hingga definisinya didukung.

Command setup penilaian harian telah dihapus setelah deployment; file migrasi penyimpanannya tetap dipertahankan. Tabel `dt01_qi_penilaian_harian` memiliki kunci group, organisasi, referensi indikator, dan tanggal. Input harian direkap dengan menjumlahkan numerator serta denominator per bulan ke tabel pengukuran lama dalam transaksi yang mengunci referensi indikator. Data bulanan lama tanpa rincian tanggal memerlukan rekonsiliasi sebelum bulan itu menerima input harian. Lampiran tanggal disimpan terpisah per tanggal. Tenggat mengikuti bulan tanggal pengisian dan tanggal mendatang ditolak.

Penilaian harian dikelompokkan dalam tab Januari–Desember. Tab menampilkan tanggal pada bulan yang dipilih dan mempertahankan pilihan setelah menyimpan. Tahun berjalan membuka bulan saat ini, tahun lain membuka Januari.

Tab bulan penilaian mengikuti tab garis bawah teal pada REST API Collection melalui kelas bersama app-nav-tabs.

Grafik penilaian unit mengikuti grafik garis Testing Page dan Summary, dengan tinggi 320 px, Poppins, garis teal lurus, marker, grid putus-putus, dan tooltip persentase. Grafik mengikuti periode frekuensi master. Harian menampilkan tanggal pada tab bulan terpilih, Bulanan menampilkan 12 bulan, Triwulanan 4 periode, Semester 2 periode, dan Tahunan 1 periode. Periode tanpa penilaian memakai null. Instance grafik dihancurkan sebelum dirender ulang.

Indikator Unit memakai `showDataLoading()` untuk membaca data dan daftar PIC. Pengajuan, perubahan PIC, penghapusan, dan penyimpanan penilaian memakai `showActionLoading()`. Data dimuat ulang setelah penilaian berhasil disimpan. Pesan gagal tetap ditampilkan tanpa pemuatan ulang otomatis.

Definisi pada tabel Indikator Unit ditampilkan dalam details tertutup secara default. Pilih “Definisi indikator” pada baris terkait untuk membuka atau menutup isi definisi. Kontrol hanya muncul jika definisi tersedia.

Tabel penilaian selain Harian menampilkan seluruh periode tanpa pagination dan pemilih jumlah baris. Harian tetap memakai pagination pada tab bulan terpilih. Tabel diinisialisasi manual dengan initDataTable setelah data periode dirender.

Tabel Indikator Unit menampilkan kolom Frekuensi pelaporan setelah Periode, bersumber dari master frekuensi indikator. Nilai yang belum tersedia ditampilkan sebagai “Belum ditentukan”.

Navigasi ringkasan memakai tombol app-filter-option seperti PE Master Kuesioner. Tautan bagian aktif memakai latar teal dan aria-current location sesuai hash URL, termasuk ketika navigasi Kembali/Maju browser digunakan.

Filter jenis indikator pada Summary memakai app-filter-option untuk Global, Mutu Nasional, dan Prioritas Rumah Sakit. Pilihan aktif menggunakan latar teal serta teks putih mengikuti referensi PE Master Kuesioner.

Summary menghitung penilaian sesuai frekuensi master. Harian memakai rincian tanggal, tanpa menghitung ulang rekap bulanannya. Bulanan memakai 12 periode, Triwulanan bulan 03/06/09/12, Semester bulan 06/12, dan Tahunan bulan 12. Jumlah periode harian mengikuti jumlah hari tahun pelaporan. Frekuensi kosong atau belum didukung tidak memiliki denominator periode dan tidak dihitung sebagai penilaian valid.

Ketercapaian target mempertahankan rumus dan arah target sebelumnya, dengan unit penilaian sesuai frekuensi. Tren tetap Jan–Des, mengelompokkan tanggal harian pada bulannya dan periode lain pada bulan akhir periode, tanpa mengulang nilai ke bulan lain. Keterlambatan memeriksa setiap tanggal/periode yang belum diisi memakai tenggat bulan terkait dan izin khusus organisasi.

Kolom Periode belum diisi pada tabel keterlambatan Summary menampilkan tombol jumlah periode. Klik jumlah untuk melihat indikator, departemen, frekuensi, dan rincian periode dalam modal yang dapat digulir. Kolom jumlah terpisah dihapus agar tidak menduplikasi angka.

Modal periode terlambat memakai modal-xl dan kartu ringkasan. Tanggal harian dikelompokkan dalam kartu bulan dengan jumlah keterlambatan dan daftar nomor tanggal; kartu menjadi satu kolom pada ponsel. Body modal dapat digulir.

Kotak rincian periode terlambat memakai grid berlebar sama untuk seluruh frekuensi. Harian memakai lima kolom tanggal per kartu bulan. Periode lainnya memakai tiga kolom pada desktop, dua pada tablet, dan satu pada ponsel, dengan teks panjang membungkus.

Kartu ringkasan jenis indikator menonjolkan persentase ketercapaian target dan progress bar teal, dengan jumlah indikator serta indikator yang sudah dinilai di bagian bawah. Nilai kosong ditampilkan sebagai tanda pisah dengan status belum ada penilaian pada progress bar. Definisi metrik tetap sama.

Ringkasan berdasarkan jenis indikator diletakkan langsung setelah kartu ketercapaian target dan metrik utama, sebelum perhatian pengisian serta Navigasi ringkasan.

Tabel keterlambatan, agregat jenis indikator, dan detail departemen pada Summary membuka 10 baris per halaman. Tombol jumlah periode belum diisi memakai badge-light-warning dari palet status bersama, dengan elemen button untuk membuka modal detail.

Rincian departemen pada baris agregat memakai kartu tabel bersama dengan pencarian berlabel Cari departemen, padding isi bersama, serta header teal lembut dan isi kartu putih mengikuti warna default. DataTables rincian diinisialisasi manual pada saat dibuka dengan 10 baris per halaman.


Kepatuhan ketepatan waktu unit memakai waktu submit pertama (first_submitted_at), dengan toleransi sampai akhir hari berikutnya setelah akhir periode dalam zona Asia/Jakarta. Input tanggal 27 pada tanggal 28 masih tepat waktu; mulai tanggal 29 terlambat. Untuk Bulanan/Triwulanan/Semester/Tahunan, batas mengikuti deadline_day pengaturan organisasi pada bulan setelah bulan akhir periode. Jika tidak dibatasi pada pengaturan, periode nonharian dikecualikan dari evaluasi ketepatan waktu. Periode dinilai setelah toleransi berakhir. Persentase = tepat waktu / (tepat waktu + terlambat) × 100%. Data lama tanpa timestamp dan periode yang masih dibuka dikecualikan; frekuensi tidak valid dikecualikan dari perhitungan dan tidak ditampilkan sebagai kolom. Edit tidak mengganti waktu submit pertama. Izin khusus pengisian mengikuti aturan organisasi yang ada dan tidak mengubah klasifikasi historis ketepatan waktu ini.

Kolom waktu tidak diketahui disembunyikan pada tabel kepatuhan. Perhitungan tetap mengecualikan timestamp kosong. Waktu submit kosong pada delapan indikator dummy teguhirawan diisi acak untuk simulasi tepat waktu/terlambat, sehingga tidak mewakili histori input aktual.

Pada kepatuhan waktu unit, periode belum diisi yang sudah melewati batas waktu langsung dihitung sebagai terlambat. Pengisian setelah tenggat tetap terlambat, sehingga perpindahan dari belum diisi ke terisi tidak memperbaiki status ketepatan waktunya.



Tabel kepatuhan unit menampilkan Departemen, Tepat waktu, Terlambat, dan Kepatuhan. Kolom jumlah periode dan kelengkapan dihilangkan karena unit dapat memiliki indikator dengan beberapa frekuensi pelaporan.

Kolom Kepatuhan pada tabel ketepatan waktu unit menampilkan persentase dua desimal dan progress bar sesuai palet bersama: kurang dari 50% merah, 50% sampai kurang dari 90% kuning, dan mulai 90% teal. Nilai kosong ditampilkan sebagai tanda pisah dengan keterangan belum ada periode yang dinilai. Pengurutan kolom menggunakan nilai persentase numerik.

Kartu Summary memakai standar padding bersama: header, body, dan footer tabel sejajar pada inset 24 px desktop dan 16 px ponsel. Kartu grafik memakai app-table-card, sementara kartu ringkasan tanpa header memakai body berpading penuh. Header rincian departemen yang berwarna tetap mengikuti inset yang sama.

Filter jenis indikator Summary dan panel agregat dibentuk dari seluruh master jenis indikator aktif, diurutkan berdasarkan nama seperti Master Indikator. Jenis tanpa penilaian tetap tersedia dengan tabel kosong.

Tabel detail Summary memakai pencarian teks untuk mencari indikator atau departemen.

Tombol hapus pilihan pada filter departemen mengikuti standar Select2 kartu filter: rata kanan kontrol dengan inset 10 px dan posisi vertikal di tengah.

Tombol Compare pada detail Summary membuka modal grafik batang teal rata-rata capaian indikator yang sama pada departemen yang sama, meliputi seluruh periode aktif/selesai. Endpoint summary/comparedata memakai scope group/org sesi dan query perbandingan bersama. Nilai kosong dipertahankan.

Master Indikator menampilkan frekuensi pada daftar ringkas serta tombol Detail untuk profil, dimensi, metode, dan cakupan pengukuran. Modal Tambah/Edit membagi form menjadi definisi dan pengukuran, dimensi mutu, cakupan, serta klasifikasi/pelaporan; field teks terkait berdampingan di desktop dan bertumpuk pada ponsel.

Modal Detail Master Indikator memakai tab Profil, Klasifikasi, Definisi, Pengukuran, dan Cakupan bergaris bawah teal sesuai referensi REST API Collection. Modal selalu membuka tab Profil saat indikator dipilih.

Indikator Unit menyediakan filter Periode pada toolbar daftar. Pilihan berasal dari master periode aktif sesuai group/organisasi sesi dan dirender pada toolbar sebelum AJAX indikator, diurutkan dari tahun terbaru. Tahun berjalan dipilih bila tersedia, atau periode terbaru; tanpa pilihan Semua periode. Daftar periode tidak dikosongkan ketika hasil indikator kosong. Select memakai wrapper ur-toolbar-period, ikon kalender, dan stylesheet toolbar bersama sesuai Testing Page. Perubahan pilihan memuat ulang data lalu menyaring berdasarkan periode_id, tanpa mengubah scope akses atau halaman input penilaian.

Daftar Indikator Unit dapat dibaca oleh pengelola unit (`dt01_gen_department_ms.user_id`) atau PIC yang ditugaskan (`dt01_qi_indikator_hd.pic`) jika departemen akun aktif sama dengan departemen indikator aktif. Unit harus aktif dan group/organisasi seluruh relasi harus sama. Kondisi akses baca dipakai bersama oleh daftar dan pembacaan lampiran. PIC yang memenuhi syarat memiliki peran pengelolaan pada indikator yang ditugaskan: Actions serta input/submit penilaian tersedia mengikuti status periode, approval, dan tenggat existing. `can_manage` berasal dari scope server yang sama; guard edit/hapus/input penilaian dan perubahan PIC memakai scope pengelola atau PIC aktif pada departemen yang sama. PIC tidak dapat memindahkan indikator ke departemen yang tidak dikelolanya. Pilihan departemen edit menyertakan departemen penugasan PIC, sementara pengajuan indikator baru tetap memerlukan pengelola unit. Empty state daftar tidak menghapus pilihan periode organisasi. Pengujian `php tests/qi/indicator-access.php` memverifikasi akses baca PIC, isolasi tenant/departemen, penolakan akun/indikator/unit nonaktif, hak submit PIC yang ditugaskan, penolakan indikator yang tidak ditugaskan, dan pencegahan perpindahan lintas departemen.

Tabel agregat Summary memakai label **Jumlah departemen** untuk banyaknya `department_id` unik per indikator (`Set.size` di `aggregateQualityIndicators`). Angka tersebut bukan ID IMUT maupun ID departemen Infinite. Nama departemen berasal dari master dan ditampilkan pada rincian **Lihat departemen**. Perubahan label tidak mengubah agregasi atau relasi UUID.

Pemilih Periode pada toolbar Summary memakai `ur-toolbar` dan `ur-toolbar-period`, ikon kalender, Select2 tanpa pencarian, serta stylesheet toolbar bersama sesuai Testing Page. ID `selectsummaryperiode`, nilai tahun, dan event pemuatan data tetap dipertahankan.

Seluruh pembacaan operasional indikator di modul QI mensyaratkan master `dt01_qi_indikator_ms.active = '1'` pada group/organisasi yang sama. Aturan mencakup pilihan master, Indikator Unit/detail/lampiran dan validasi input, PIC pada periode, Summary/agregat/tren/kepatuhan/keterlambatan/perbandingan, Fishbone/PDSA yang tertaut, serta sumber laporan dan lampirannya. Analisis mandiri tanpa referensi indikator tetap tersedia. Penilaian dan histori tidak dihapus atau dimutasi ketika disembunyikan.

PDF tersimpan memakai metadata `.visibility` berisi hash status master per periode dan hash isi PDF. Akses viewreport memeriksa revisi ini; laporan legacy tanpa metadata atau status master yang berubah memicu pembuatan ulang melalui alur existing. Hash diambil sebelum pemuatan data dan rendering, sehingga perubahan status selama proses terdeteksi pada pembukaan berikutnya. PDF yang sudah diunduh di luar aplikasi merupakan snapshot terpisah. Pengujian `php tests/qi/active-indicators.php` memverifikasi filter agregasi, grafik, referensi langsung, analisis tertaut, pilihan master, dan invalidasi laporan dengan fixture SQLite sintetis. Verifikasi query MySQL asli dilakukan read-only; rendering PDF dan browser belum diuji ulang.

Halaman pengelolaan Master Indikator menampilkan status aktif dan nonaktif agar dapat dikelola. Kolom **Status** memakai `badge badge-light-success` untuk **Aktif** dan `badge badge-light-danger` untuk **Nonaktif**, sesuai palet bersama. Pengecualian tampilan ini hanya berlaku pada katalog pengelolaan master; pilihan indikator, ringkasan, grafik, penilaian, dan laporan operasional tetap menyaring master aktif.

Master Indikator menyediakan kartu Filter status indikator dengan tombol Semua/Aktif/Nonaktif menggunakan komponen bersama `app-filter-options` seperti Navigasi ringkasan. Status dipilih lewat `aria-pressed`; filter DataTables hanya berlaku pada tabel master, berjalan bersama pencarian teks, dan bertahan saat daftar dimuat ulang. Caption mengikuti jumlah baris setelah seluruh filter diterapkan. Tidak ada perubahan status database ketika memilih filter.

Grafik tren capaian pada detail Indikator Unit memakai rentang sumbu Y dari nilai minimum–maksimum yang tersedia, dengan ruang 15% dari selisih nilai (minimal 1 poin persentase) dan batas 0–100%. Data kosong tetap null; tanpa nilai tersedia skala memakai 0–100%.

Sumber penilaian mengikuti frekuensi pelaporan master: Harian memakai dt01_qi_penilaian_harian, Bulanan memakai dt01_qi_indikator_it. Pada daftar Indikator Unit, rekap bulanan indikator Harian dihitung dari total numerator dan denominator harian pada bulan/tahun terkait. Grafik Harian hanya memakai rincian harian, tanpa fallback bulanan. Jika tidak ada data harian, capaian tetap kosong.

Pemilihan sumber berdasarkan frekuensi master juga berlaku pada Summary, Summary Departemen, perbandingan periode, tren, dan laporan periode/PDF melalui assessmentSource. Rincian PDF menampilkan tanggal untuk Harian. Revisi laporan tersimpan memasukkan frekuensi master agar laporan lama perlu dibuat ulang setelah frekuensi berubah. Tidak ada penghapusan atau pemindahan data penilaian. Penyimpanan harian dan rekap existing tetap dipertahankan beserta guard rekonsiliasi data lama.

Tampilan target pada daftar/detail Indikator Unit, Summary, perbandingan, dan laporan memakai arah master target_capaian: L ditampilkan ≤, H ditampilkan ≥. Nilai R atau arah yang belum ditentukan tidak diberi operator asumtif. Penambahan operator tidak mengubah rumus atau warna capaian.

Kolom Target pada tabel Indikator Unit menampilkan badge peringatan “Operator target belum ditentukan” jika target_capaian kosong. Nilai nonkosong selain L/H diberi label “Operator target belum didukung”, tanpa menyimpulkan status tercapai.
