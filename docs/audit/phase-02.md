# Phase 02 · Claim Intelligence

Audit dan validasi 16 Desember 2026. [Indeks](../README.md) · [UR](../knowledge/modules/ur.md) · [Klaim](../knowledge/modules/klaim.md) · [FAQ](../../app/Modules/Developer/Config/HelpGuides.php).

Pembaruan konsolidasi tarif: `ur/tarifpositif` dan `ur/tarifnegatif` kini diarahkan ke `ur/tarif` (termasuk `/detail`) dengan pilihan jenis yang tetap. Controller lama dihapus, model dan rumus dipertahankan. Katalog aktif aplikasi telah diverifikasi: modul **Selisih Tarif** dibuat, dua entri lama dinonaktifkan dalam transaksi dengan cadangan katalog lokal. Grant tidak diubah; izin baru diberikan melalui HR Akses. Catatan inventaris di bawah merekam keadaan sebelum konsolidasi ini. Rujukan perilaku terkini ada di [UR](../knowledge/modules/ur.md).

## Perbaikan pemuatan data dan Select2

Pemeriksaan koneksi aktif mengikuti Database.defaultGroup, yang berbeda dari default. Log menunjukkan timeout max_statement_time 8 detik. Kueri tahunan digabung dengan WITH ROLLUP agar jumlah unik dan LOS tetap tepat, tanpa membaca periode aktif dua kali. Filter satu bulan memakai satu agregasi. Dataset terkait hanya membawa kolom yang diperlukan, dengan layanan disaring sebelum pengelompokan.

Batas statement tahunan 75 detik dan bulanan 25 detik, dengan anggaran permintaan 95 detik. Browser menunggu hingga 105 detik. Ringkasan memakai cache 120 detik terpisah menurut sesi, izin dan organisasi. Perbarui melewati cache. Impor berhasil membatalkan cache. Sesi ditutup sebelum kueri agar permintaan lain dapat berjalan. Select2 memakai komponen bersama.

147 pemeriksaan SQLite lulus. Pemeriksaan tahunan lanjutan pada database aktif ditolak peninjauan otomatis karena risiko beban. Waktu akhir pada server aktif belum diverifikasi.

## Keputusan dan batas verifikasi

Navigasi sidebar, navbar dan launcher memakai hasil `Modelrouting::menu()` dari `dt01_gen_modules_ms` sesuai hak akses. Nama, ikon, induk dan urutan menu UR dan Klaim dipertahankan. Claim Intelligence hanya muncul di menu jika terdaftar, aktif dan diizinkan. [ClaimWorkspace](../../app/Modules/Klaim/Services/ClaimWorkspace.php) mengelompokkan tautan di dalam Laporan & impor pada `klaim/intelligence`.

Pemeriksaan metadata dalam transaksi baca-saja pada konfigurasi default mendapati MariaDB 10.4.22 dan 17 tabel terlihat. Katalog `dt01_gen_modules_ms` tidak ditemukan (1146), tabel BPJS dan grant yang diperlukan tidak tampak. Tidak ada pengambilan data pasien atau pembacaan hasil klaim aktual. ID, nama menu deployment, grant per pengguna, FK fisik, volume, indeks, tipe kolom, kelengkapan impor dan hasil finansial deployment belum terverifikasi. Tidak ada perubahan skema, indeks, grant, record, konfigurasi atau layanan deployment. Belum ada persetujuan penghapusan permanen. Jangan menganggap koneksi lain sebagai target.

## Inventaris dan matriks konsolidasi

[Routes](../../app/Config/Routes.php) mendispatch package/controller ke `index`, disusul method bila ada. Setiap baris di bawah memetakan satu unit izin. Nama di kolom fungsi adalah deskripsi sumber, bukan hasil baca label deployment. **ID modul sekaligus ID menu** adalah `dt01_gen_modules_ms.modules_id` yang dicari dengan pasangan package dan def_controller. ID submenu induk adalah `modules_header_id`. Lihat perintah inventory untuk resolusi nyata. Semua ID dan rute lama dipertahankan, tidak ada rute kedaluwarsa. Induk dapat dipindah lewat migrasi terbatas di bawah. Tidak ada dampak ke tabel transaksi.

Untuk menghindari ambiguitas, `X` pada kolom controller merujuk ke `app/Modules/<Package>/Controllers/X.php`, model `Models/XModel.php`, tampilan `Views/v_<controller>.php`. Semua memakai toolbar sepadan. `D` juga mempunyai `detail`, `v_<controller>detail` dan JS detail, kecuali tarif yang berbagi `v_tarifdetail` dan `tarifdetail.js`. `S` berarti `summary` dan `cases`. `U` = dt01_bpjs_ur_dt, `B` = dt01_bpjs_pending_klaim, `M` = master INA-CBG. Risiko rendah untuk pemindahan link, sedang untuk audit atau rumus khusus, tinggi untuk pemadanan atau import. Semua pertahankan grant route persis dan fungsi pada kolom terakhir.

| Rute dan izin | Controller | Sumber | Analisis terpadu dan strategi | Risiko | Fungsi dan dependensi dipertahankan |
| --- | --- | --- | --- | --- | --- |
| ur/dashboard | Dashboard | U | Ringkasan, Utilisasi dan Finansial, satu periode | sedang | dataraweklaim, tren, CRR, severity dan komponen |
| ur/dataeklaim | Dataeklaim | U+B | Klinis, DPJP dan Explorer, detail tetap terpisah | tinggi | dataraweklaim, review, reviewcharts, reviewtrend, InternalReviewModel, EpisodeReview, riwayat |
| ur/analystsl | Analystsl | U | Utilisasi, severity sebagai dimensi | sedang | summary, simulation, v_analystslsimulation, simulasi tersendiri |
| ur/casemixindex | Casemixindex | U+M | Utilisasi, CMI khusus | sedang | summary, datakelompokkasus, datacmg, dataseveritylevel, cakupan cost weight |
| ur/los | Los | U | Utilisasi, durasi dan perbandingan | sedang | D S, LOS kurang dari 2 |
| ur/severity1 | Severity1 | U | Utilisasi, selector severity | sedang | D S, SL I dengan LOS di atas 7 |
| ur/severity3 | Severity3 | U | Utilisasi, selector severity | sedang | D S, SL III dengan LOS di bawah 4 |
| ur/biaya | Biaya | U | Finansial, komponen dan dimensi | sedang | D S, components, rincian biaya |
| ur/tarifnegatif | Tarifnegatif | U | Finansial, satu skala bertanda | sedang | D S, rawdata, total_tarif < tarif_rs |
| ur/tarifpositif | Tarifpositif | U | Finansial, satu skala bertanda | sedang | D S, rawdata, total_tarif > tarif_rs |
| ur/topup | Topup | U | Finansial, pemeriksaan khusus | sedang | D S, aturan topup.json, CaseRuleModel |
| ur/diagnosa | Diagnosa | U | Klinis, diagnosis dan prosedur | sedang | D S, kelompok ppk1.json |
| ur/auditkoding | Auditkoding | U+B | Klinis, aturan terpisah dari statistik | tinggi | D S, indicators, sequencingDetails, auditkoding.json, modal |
| ur/auditmedik | Auditmedik | U | Klinis, catatan audit | sedang | rawdata, catatan kasus terpilih |
| ur/dm | Dm | U | Klinis, kohort khusus | sedang | D S, E11.9 dengan prosedur 96.71 atau 96.72 |
| ur/icu | Icu | U | Klinis, kohort khusus | sedang | D S, icu_indikator selain 0 |
| ur/malnutrisi | Disease-Related Malnutrition | U | Klinis, kohort khusus | sedang | D S, klasifikasi diagnosis dan lama rawat |
| ur/pneumonia | Pneumonia | U | Klinis, kohort khusus | sedang | D S, kriteria J12–J18 dan J22 |
| ur/tumor | Tumor | U | Klinis, kohort khusus | sedang | D S, tumor.json |
| ur/ventilator | Ventilator | U | Klinis, kohort khusus | sedang | D S, prosedur ventilasi |
| klaim/pending | Pending | B | Klaim, satu pemilih status | tinggi | summary, dataraweklaim, dataalgoritmatype, dataalgoritmabreakdown, dataraweklaimdetail, PendingAnalytics |
| klaim/berulang | Berulang | B+U | Klaim, penelusuran terarah | tinggi | dataraweklaimdetail, algoritma Prosedur berulang |
| klaim/slitlamp | Slitlamp | B+U | Klaim, penelusuran terarah | tinggi | dataraweklaimdetail, teks algoritma Slitlamp |

[Controller UR](../../app/Modules/Ur/Controllers/) · [model UR](../../app/Modules/Ur/Models/) · [view UR](../../app/Modules/Ur/Views/) · [JS UR](../../public/assets/js/ur/) · [CSS UR](../../public/assets/css/ur/) · [Klaim](../../app/Modules/Klaim/) · [JS Klaim](../../public/assets/js/klaim/) · [CSS Klaim](../../public/assets/css/klaim/).

Aset halaman mengikuti package/controller melalui head dan script. Alias simulasi mengarah ke `ur/analystsl/simulation`. Analisis berulang dan Slitlamp memakai `claimcases.js` serta `line-chart.js` bersama Pending. Banyak laporan UR mengulang tahun, layanan, tren Apex, daftar DataTables dan cetak `window.print`. Tidak ditemukan dasar untuk menggabungkan semua aturan kasus, master, catatan audit dan simulasi menjadi satu rumus. Pemilih dimensi menggantikan navigasi berulang untuk kebutuhan umum. Cetak dan rincian asli tetap berada pada laporan masing-masing. Kalender pulang dan parameter baru dipusatkan tanpa menulis ulang kontrak lama.

## Registrasi, izin dan migrasi

[AuthFilter](../../app/Filters/AuthFilter.php) memeriksa sesi, [AccessModel](../../app/Modules/Hr/Models/AccessModel.php) memeriksa akun aktif tanpa suspend dan grant `dt01_gen_user_module_access` per group, organisasi dan pengguna. `dt01_gen_access_manager` hanya memberi hak pengelolaan. `dt01_gen_user_module_access_log` menyimpan histori. Tidak ditemukan tabel role terpisah yang mengubah keputusan [ModuleAccess](../../app/Libraries/ModuleAccess.php). [Modelrouting](../../app/Models/Modelrouting.php) memasok katalog aktif. [MastermodulesModel](../../app/Modules/Developer/Models/MastermodulesModel.php) dan ModuleCatalogSync tetap mengelola ID fisik.

- Akses langsung ke halaman analitik memerlukan minimal satu grant aktif di matriks. Jangan membuat satu grant pengganti. Kontrol per sumber diulang pada setiap POST termasuk saat ekspor. Menu Master Modules dan editor HR tetap dapat mengelola setiap rute asli.
- Dashboard UR dengan `koders` membuka statistik dasar serta 18 komponen. Data e-Klaim dengan `koders` membuka statistik episode dan dimensi DPJP, kode, durasi, serta SEP unik. Pending dengan `kodeppk` membuka data BAHV. Hanya kombinasi Data e-Klaim dan Pending dengan kedua kode dapat membuka dataset terkait. Grant laporan khusus tidak mewarisi dataset ini.
- Cakupan transaksi mengikuti kode RS atau PPK yang diisi Auth dari organisasi. Tidak ditemukan kolom departemen pada kontrak transaksi yang dimanfaatkan model. Periksa pemetaan bila beberapa organisasi berbagi satu kode. Jangan menebak pembagian data berdasarkan nama dokter.
- Dua handler POST bersama tetap memakai hak paket. [Impor e-Klaim](../../app/Controllers/Ur.php) dan [Modelur](../../app/Models/Modelur.php) memeriksa SEP lalu insert atau update. Pencarian sekarang terikat. [Impor BAHV](../../app/Controllers/Bahv.php) memakai [ModelBahv](../../app/Models/ModelBahv.php) untuk insert per baris. Impor TXT atau Excel tetap lewat modal serta JS root. Perubahan hanya pada pemanggilan refresh dan binding. Kunci aktual dan idempotensi BAHV di deployment belum diketahui. Hindari mengimpor ulang tanpa memeriksa duplikasi.
- Risiko lama yang perlu keputusan pemilik data adalah pencarian dan update impor UR berdasarkan SEP saja, kode RS dari berkas, ID BAHV tetap di handler dan perbedaan kode RS/PPK pada dua rincian klaim lama. Kedua rincian memasok kode PPK ke kedua sisi, memilih tarif bila tunggal per SEP. Jangan pakai hasil tersebut sebagai pembuktian relasi lintas sumber. Kebijakan kepemilikan, impor dan deduplikasi tetap perlu verifikasi sebelum penggunaan operasional.

### Urutan migrasi opsional

[CLI](../../tools/claim-catalog.php) dan [ClaimCatalog](../../app/Modules/Klaim/Services/ClaimCatalog.php) memakai koneksi default aplikasi. Jalankan hanya di target yang telah dikenali dan disetujui. Simpan backup standar DB sesuai operasi. Jangan menyinkronkan Master Modules selama migrasi.

1. `php tools/claim-catalog.php inventory` menampilkan metadata tabel, perkiraan volume, indeks, referensi FK, nama, ID, induk dan jumlah grant per rute tanpa identitas pengguna. Cocokkan 23 rute, status, dependensi lain di deployment dan nama induk. Penyimpangan memerlukan pemeriksaan. Jangan memakai ID contoh dari tes.
2. `php tools/claim-catalog.php plan ID_FOLDER_KLAIM ID_FOLDER_UR` memeriksa dua folder aktif sejenis dan setingkat, khusus untuk anak langsung yang dikenali. Rute lain, submenu bertingkat, duplikat, induk ber-controller atau siklus menghentikan rencana otomatis. Pertahankan struktur katalog yang ada jika struktur berbeda. Arsip JSON berisi nilai sebelum dan sesudah untuk kolom yang dapat berubah beserta konteks ID di `writable/claim-catalog/<SHA256>.json`. Simpan di lokasi privat dan lindungi digest. Tidak ada penulisan DB pada inventory atau plan.
3. Periksa perubahan per ID dan izin. Sesudah persetujuan pada target, `php tools/claim-catalog.php apply SHA256 --verified-target` mengunci katalog transaksional, memverifikasi ulang arsip dan grant folder, mengganti judul induk Klaim, memindahkan urutan anak UR dan menonaktifkan induk UR kosong. Semua ID rute dan grant tetap. Kegagalan verifikasi membatalkan transaksi.
4. Ulang inventory, uji akun kedua paket, akun terbatas, status nonaktif dan bookmark. Untuk membalik perubahan, `php tools/claim-catalog.php rollback SHA256 --verified-target` memerlukan kecocokan kondisi sesudah. Perubahan konkuren pada baris terkait menghentikan pemulihan. Jangan memaksakan rollback bila ada konflik.
5. Belum ada folder target terverifikasi yang aman dihapus. Tidak ada perintah DELETE. Induk nonaktif pada simulasi dipertahankan agar rollback tidak kehilangan histori. Verifikasi FK, sinkronisasi eksternal dan persetujuan eksplisit sebelum penghapusan permanen di target.

## Layanan dan kamus analitik

[Controller](../../app/Modules/Klaim/Controllers/Intelligence.php) menerima GET halaman dan POST `klaim/intelligence/explore`. [ClaimAnalytics](../../app/Modules/Klaim/Services/ClaimAnalytics.php) mendefinisikan kapabilitas. [IntelligenceModel](../../app/Modules/Klaim/Models/IntelligenceModel.php) memilih agregasi dan membatasi hasil. [View](../../app/Modules/Klaim/Views/v_intelligence.php), [interaksi](../../public/assets/js/klaim/intelligence.js), [grafik](../../public/assets/js/klaim/intelligence-charts.js) dan [CSS](../../public/assets/css/klaim/intelligence.css) memakai shell Spatial serta logo RSUD.

Kontrak memakai form POST. `source` bernilai episode, claim atau linked. `mode` bernilai explore, summary atau components. `year` wajib 2014 sampai tahun berjalan. `month` kosong atau 1–12, `service` kosong, 1 inap atau 2 jalan. `status` hanya pada claim, kosong atau PENDING, TIDAK LAYAK, DISPUTE. `dimension` wajib tersedia di katalog sumber, `split` opsional dan berbeda. `metric` serta `aggregation` harus cocok. `sort` menerima high, low atau label. `offset` kelipatan 50 dari 0 sampai 1000. Dua pasangan `filter/value` dan `second/other` opsional. Parameter tak dikenal, array, identifier ilegal dan nilai terlalu panjang ditolak. Pembatas organisasi berasal dari sesi. Hasil 200 memuat `responseCode` 00 dan `responseResult`. Izin ditolak 403, verb salah 405, input tidak valid 422 dan kegagalan layanan 503. Sesi habis mengikuti filter aplikasi.

### Dimensi

- U memakai `kode_rs` dan `discharge_date`. B memakai `KODEPPK` dan `TGLPULANG`. Interval mulai inklusif sampai awal periode berikutnya eksklusif. Bulan tetap pada posisi Jan–Des. Pembanding memakai tahun kalender sebelumnya dan filter sama. Data tahun berjalan dapat belum lengkap. Tidak ada proyeksi tahunan.
- Bersama, bulan, layanan `ptd/JNSPEL`, severity `sl/SL`. Kode INA-CBG `inacbg/KDINACBG` tersedia pada detail U dan B. Label kosong dikumpulkan ke Belum terisi. Layanan di luar 1 dan 2 tetap dipisahkan dari keduanya.
- Detail U, DPJP berdasarkan huruf besar hasil trim, kode pertama `diaglist` dan `proclist` sebelum pemisah titik koma, kelas LOS inap 0–<2, 2–<4, 4–7, >7–14, >14, nilai perlu diperiksa dan di luar rawat inap. Nama dapat memiliki variasi penulisan. Tidak ada master spesialisasi yang digunakan. Kode pertama bukan representasi seluruh daftar.
- B, `STATUS` dan kategori `ALGORITMA_TYPE`. Label kategori menghapus titik akhir sesuai Pending. Rincian multi-algoritma tetap di PendingAnalytics, yang menghitung potongan teks dan dapat menghasilkan lebih banyak butir dari baris. Bukan analisis sebab klinis.
- Terkait, kelompok U dengan SEP terisi dan tepat satu baris per SEP yang di-trim, tanggal pulang dan layanan 1/2 pada RS tersebut. Kunci peka huruf. Lakukan HAVING COUNT(*) = 1 sebelum filter dokter. B diagregasi per kunci yang sama dalam PPK dan jendela pulang lalu LEFT JOIN ke U unik. Status atau kategori majemuk ditandai, tidak dibuat urutan histori. Tanpa padanan berarti tidak ada pasangan memenuhi kriteria, termasuk kemungkinan data belum lengkap. Selisih hari, perbedaan layanan atau episode ambigu dapat menurunkan cakupan.

### Metrik

| Ukuran | Rumus, satuan dan perlakuan kosong |
| --- | --- |
| n dan volume | COUNT(*) baris U, baris B atau kunci U unik pada linked. Tidak menghitung pasien unik. Inap dan jalan menghitung flag 1/2. |
| SEP unik, DPJP | COUNT DISTINCT teks terisi setelah trim per kelompok. DPJP juga dinormalisasi huruf besar. Tidak dijumlahkan lintas kelompok. |
| LOS dan sinyal | Rerata hari LOS terisi pada rawat inap, n LOS sebagai pembagi. Flag inap LOS <2, SL I >7, SL III <4 mengikuti Dashboard. Tidak menetapkan anomali klinis otomatis. |
| Tarif | SUM atau AVG terisi dalam rupiah untuk `tarif_rs`, `total_tarif` INA-CBG termasuk tambahan, `idrg_total_tarif`. Jumlah terisi per kolom ditampilkan. Rerata tarif tidak mewakili biaya riil. |
| Selisih | SUM(total_tarif) dikurangi SUM(tarif_rs), mengikuti Dashboard. Kedua agregat memiliki cakupan non-null masing-masing. Tanpa salah satu total hasil null. Positif dan negatif menghitung perbandingan per baris yang keduanya terisi. Selisih bukan laba, rugi atau penerimaan. |
| Komponen | SUM dan COUNT terisi masing-masing dari 18 kolom sesuai konstanta COMPONENTS, termasuk obat, obat kronis dan obat kemo. Tidak menganggap total komponen sama dengan tarif RS. |
| Pengajuan | SUM atau AVG PENGAJUAN terisi semua baris B terfilter. Pending hanya baris berstatus PENDING setelah trim dan kapitalisasi. Nol tetap nol. Nominal kosong tidak menambah denominator. |
| Status | Jumlah baris PENDING dan TIDAK LAYAK terpisah. DISPUTE hanya bila teks eksplisit, tanpa bukti ditampilkan —. Status lain tetap muncul pada distribusi. Tidak disimpulkan lunas, selesai, ditolak final atau berpindah tahap. |
| Terkait | Padanan, pending dan dispute menghitung kunci U dengan setidaknya satu baris B terkait yang memenuhi kondisi. Proporsi deskriptif = 100 × kunci dengan pending / seluruh kunci U unik yang lolos filter, termasuk tanpa padanan. Tidak mengukur tingkat penolakan dari seluruh pengajuan. Nominal pending tetap SUM nilai terisi dari semua baris B pending pada kunci cocok. Tampilkan jumlah nominal terisi dan baris pending. |
| Perubahan | 100 × (sekarang − pembanding) / nilai absolut pembanding pada kartu yang memiliki kedua nilai dan pembanding bukan nol, kecuali selisih tarif. Perbandingan Pending lama tetap memakai bulan sebelumnya sesuai PendingAnalytics. |

Kelompok tanpa observasi tidak dibuat menjadi nol. Tampilan ringkas memakai locale Indonesia dan pembulatan tampilan, tabel angka memakai hingga dua desimal. CSV membawa nilai query. Tidak ada validasi penerimaan aktual, penetapan urutan verifikasi atau klaim hubungan kausal. Untuk CMI lihat [aturan bisnis](../knowledge/business-rules.md). Rumus CMI lama tidak diubah.

## Visualisasi, kinerja dan pengamanan

- Ringkasan memakai kartu, tren kecil dan garis ApexCharts. Utilisasi, Finansial, Klinis, DPJP dan Klaim menyediakan pilihan awal berbeda di atas mesin eksplorasi yang sama. Filter global tetap saat pindah tab. Status dan penelusuran kelompok diatur ulang. Kelompok yang dipilih menjadi filter dengan maksimum dua dimensi. Profil perbandingan memakai periode serta layanan global.
- Batang bertanda membedakan selisih. Matriks memetakan intensitas absolut hingga 12 kolom. Jejaring dua sisi untuk jumlah menampilkan maksimal 10 kategori tiap sisi. Garis menghubungkan pasangan teramati, bukan arus transaksi. Diagram DPJP memetakan volume, ALOS, jumlah LOS terisi dan tanda selisih. Urutan awal DPJP alfabetis. Pertimbangkan kompleksitas, volume dan cakupan sebelum perbandingan dua profil.
- Pasangan dimensi dengan bulan memakai matriks kalender 12 bulan atau tabel. Ruang 3D adalah proyeksi ortografis SVG interaktif untuk dua dimensi dan nilai bertanda, hingga 8 × 8 kategori dari halaman aktif. Putar untuk mengurangi tumpang tindih, pilih titik dengan klik atau keyboard. Gunakan tabel untuk angka tepat dan kelompok di luar batas visual. Tanpa identitas pasien, kamera otomatis, GPU wajib atau model eksternal. Warna tidak menggantikan angka. Tidak dibuat Sankey atau lintasan status tanpa riwayat yang mendukung.
- Gunakan kembali Apex dan SVG. amCharts sudah ada untuk kebutuhan lain. ECharts, D3, Three.js, WebGL, 3D Force Graph dan GSAP tidak diperlukan untuk ukuran agregat yang dibatasi ini. Tidak ada dependensi baru. SVG hanya digambar saat perlu. Instance Apex dan DataTables dibersihkan saat beralih. Browser membatalkan permintaan lama, menunggu 170 ms setelah perubahan, dan menghentikan penantian analitik setelah 30 detik. Pembatalan browser tidak menjamin pembatalan di server.
- SQL terikat dengan ekspresi dari katalog server, satu periode atau pembanding, maksimal dua dimensi dan 50 kelompok per batch ditambah satu penanda hasil lanjutan. Dataset tidak dimuat mentah oleh Explorer. Untuk MariaDB gunakan max_statement_time 8 detik per statement, MySQL memakai hint MAX_EXECUTION_TIME. Belum diuji pada Oracle MySQL. Tidak ada cache lintas pengguna. Tabel lokal memecah batch aktif. Tombol Berikutnya meminta batch server baru.
- Ekspor meminta ulang batch yang diotorisasi, menetralkan awalan formula pada teks, dan membuat CSV lokal. Pencarian DataTables tidak mengurangi batch CSV. Favorit hanya menyimpan satu konfigurasi nondata di sessionStorage tab, tanpa filter kategori, hasil, dokter atau kredensial. Hasil API private no-store. Tidak ada pengiriman dataset ke layanan pihak ketiga. Template tetap memakai font dan pustaka XLSX eksternal yang telah ada. Periksa kebijakan aset organisasi sebelum deployment.
- Cek EXPLAIN dan kardinalitas pada target sebelum mempertimbangkan indeks. Kandidat uji mencakup kode RS atau PPK, tanggal pulang lalu layanan. Tidak ada DDL untuk aplikasi. Model laporan lama seperti rincian kohort dan pemecahan algoritma masih dapat memuat hasil besar. Pencarian SEP impor UR serta query rawdata audit medis, audit koding dan top-up kini memakai binding. Tidak ada perubahan rumus.

## Bukti pengujian

| Pemeriksaan | Hasil |
| --- | --- |
| `php -d extension=sqlite3 tests/klaim/intelligence.php` | 133 pemeriksaan SQLite memori. Pembanding DashboardModel dan PendingModel memakai sesi sintetis RS/PPK, periode dan filter sama. Mencakup kombinasi dimensi, ukuran, grant, batas parameter, nilai kosong, nol dan data luar cakupan. |
| `php -d extension=sqlite3 tests/klaim/catalog.php` | 23 route pada katalog sintetis, pemindahan, rollback, perubahan konkuren, rencana rusak dan folder ber-grant. ID dan grant tetap. |
| `php tests/klaim/pending.php`, `php -d extension=sqlite3 tests/hr/access.php`, `php tests/developer/spatial-launcher.php` | 20 pemeriksaan pending, 40 izin dan 8 launcher lulus. PHP CLI perlu mengaktifkan SQLite per proses. |
| MariaDB 10.4.22 temporer | 134 pemeriksaan termasuk pagination dan pengujian katalog terpisah. Tiga query rawdata dengan binding berjalan pada fixture tanpa kasus cocok. Setelah tambahan 50.000 episode dan 15.000 snapshot sintetis, satu putaran pengelompokan memerlukan 250–279 ms untuk episode, 59–65 ms untuk BAHV, 641–662 ms untuk terkait pada dua eksekusi lokal. EXPLAIN filter satu bulan menggunakan range pada indeks fixture. Ini bukan SLA atau hasil produksi. |
| Chrome headless, PHP loopback dan SQLite memori | Login sintetis, Testing Page, hub, bookmark Dashboard/Data e-Klaim/Pending, izin Dashboard saja, Data e-Klaim saja, Pending saja, tanpa izin dan gabungan. Sumber lain ditolak 403, dimensi ilegal 422, GET untuk analisis 405. Dua handler impor masing-masing memproses dua baris valid dan menolak satu tanpa SEP pada skema uji. Modal terbuka. Tidak menguji pembacaan workbook nyata. |
| Navigasi katalog | Chrome dengan katalog sintetis CLARE dan Klaim BPJS. Sidebar, navbar dan launcher mempertahankan urutan, subfolder dan rute Data e-Klaim. Claim Intelligence hanya muncul satu kali ketika terdaftar dan diizinkan, serta tidak muncul jika barisnya tidak ada. |
| Interaksi | Filter status, periode tanpa data, dua profil, matriks, jejaring via keyboard, 3D, dua filter, pemulihan favorit, CSV, layar penuh, 503 sintetis dan pemulihan. Tidak ada overflow dokumen pada pengujian 320, 390, 768, 1024 dan 1366 px. Aset luar diblokir selama uji. |

Rekonsiliasi [fixture](../../tests/klaim/analytics-fixture.php) menghasilkan 6 episode, RS 360, INA-CBG 370, selisih +10, iDRG 140 dan ALOS 4 hari dari 3 nilai. Tujuh baris BAHV memiliki 4 SEP terisi unik, pengajuan 120 dan pengajuan pending 112. Pengulangan status, tanggal tidak cocok, layanan berbeda, SEP kosong dan episode ganda menyisakan 3 kunci episode layak, 2 dengan padanan, 1 dengan pending dan nominal pending terkait 90. Tidak terjadi penggandaan tarif UR.

### Batas penerimaan

Belum ada uji beban serentak, rekonsiliasi periode nyata, cakupan semua halaman legacy dengan data operasional, pengujian semua browser, audit skema target atau pelaksanaan migrasi di deployment. Tidak ada penghapusan record. Verifikasi target yang benar, aturan kepemilikan impor dan interpretasi proporsi lintas sumber bersama pengelola data sebelum menerima hasil sebagai laporan operasional. Skill lokal teguh-dev-workflow dan teguh-data-analysis tidak tersedia pada sesi ini. Audit mengikuti pedoman repositori dan implementasi aktual.

Pembersihan lanjutan atas permintaan pengguna: tiga entri katalog lama (UR Tarif Positif, UR Tarif Negatif, PE Dashboard PROM) dan sembilan grant terkait dihapus dalam transaksi dengan cadangan lokal. PE Dashboardpremprom tidak ditemukan di katalog. Verifikasi memastikan empat route lama tidak tersisa di katalog, grant target kosong, serta record Selisih Tarif dan Dashboard PE tetap sama. Riwayat audit akses dipertahankan.
