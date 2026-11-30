# QI — indikator dan laporan mutu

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

Master Indikator memakai banner Betawi dan kartu tabel bersama, pencarian, serta toolbar Tambah indikator/Perbarui. Pengambilan data, penyimpanan, dan perubahan status memakai showDataLoading di beforeSend. Form mencegah submit berulang dan tabel ditandai manual untuk inisialisasi DataTables. File UI terkait berada di view, Modal, Toolbar, CSS, dan JS masterindikator.

Summary memakai banner modul bersama dan kartu tabel untuk rincian. Pemuatan periode memakai showDataLoading sebelum AJAX, dengan hasil dan pesan gagal ditampilkan setelah modal pemuatan selesai.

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

Setup penyimpanan tanggal memakai `php spark qi:setup-assessment`. Tabel `dt01_qi_penilaian_harian` memiliki kunci group, organisasi, referensi indikator, dan tanggal. Input harian direkap dengan menjumlahkan numerator serta denominator per bulan ke tabel pengukuran lama dalam transaksi yang mengunci referensi indikator. Data bulanan lama tanpa rincian tanggal memerlukan rekonsiliasi sebelum bulan itu menerima input harian. Lampiran tanggal disimpan terpisah per tanggal. Tenggat mengikuti bulan tanggal pengisian dan tanggal mendatang ditolak.

Penilaian harian dikelompokkan dalam tab Januari–Desember. Tab menampilkan tanggal pada bulan yang dipilih dan mempertahankan pilihan setelah menyimpan. Tahun berjalan membuka bulan saat ini, tahun lain membuka Januari.

Tab bulan penilaian mengikuti tab garis bawah teal pada REST API Collection melalui kelas bersama app-nav-tabs.

Grafik penilaian unit mengikuti grafik garis Testing Page dan Summary, dengan tinggi 320 px, Poppins, garis teal lurus, marker, grid putus-putus, dan tooltip persentase. Grafik mengikuti periode frekuensi master. Harian menampilkan tanggal pada tab bulan terpilih, Bulanan menampilkan 12 bulan, Triwulanan 4 periode, Semester 2 periode, dan Tahunan 1 periode. Periode tanpa penilaian memakai null. Instance grafik dihancurkan sebelum dirender ulang.

Pemuatan data, pengajuan, perubahan PIC, penghapusan, dan penyimpanan penilaian Indikator Unit memakai showDataLoading pada beforeSend sesuai referensi modal progres bersama. Data dimuat ulang setelah penilaian berhasil disimpan. Pesan gagal tetap ditampilkan tanpa pemuatan ulang otomatis.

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

Kartu Filter departemen berada sebelum tabel detail Summary. Select2 memuat departemen aktif sesuai group dan organisasi. Pilihan menyaring tabel detail berdasarkan department_id secara langsung, bekerja bersama pencarian teks, dan bertahan saat periode dimuat ulang. Pilihan Semua departemen menghapus filter unit.

Tombol hapus pilihan pada filter departemen mengikuti standar Select2 kartu filter: rata kanan kontrol dengan inset 10 px dan posisi vertikal di tengah.

Tombol Compare pada detail Summary membuka modal grafik batang teal rata-rata capaian indikator yang sama pada departemen yang sama, meliputi seluruh periode aktif/selesai. Endpoint summary/comparedata memakai scope group/org sesi dan query perbandingan bersama. Nilai kosong dipertahankan.

Master Indikator menampilkan frekuensi pada daftar ringkas serta tombol Detail untuk profil, dimensi, metode, dan cakupan pengukuran. Modal Tambah/Edit membagi form menjadi definisi dan pengukuran, dimensi mutu, cakupan, serta klasifikasi/pelaporan; field teks terkait berdampingan di desktop dan bertumpuk pada ponsel.

Modal Detail Master Indikator memakai tab Profil, Klasifikasi, Definisi, Pengukuran, dan Cakupan bergaris bawah teal sesuai referensi REST API Collection. Modal selalu membuka tab Profil saat indikator dipilih.
