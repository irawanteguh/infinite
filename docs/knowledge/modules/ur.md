# UR — analisis e-Klaim dan peninjauan episode

[Claim Intelligence](../../audit/phase-02.md) tersedia di `klaim/intelligence` sesuai izin sumber. Menu aplikasi mengikuti hierarki dan urutan `dt01_gen_modules_ms`. Laporan & impor mengelompokkan tautan di dalam halaman analitik. Lihat inventaris, metrik, dan batas rekonsiliasi sebelum membandingkan sumber.

Dashboard UR membuka langsung filter dan grafik tanpa heading halaman tambahan. Dashboard UR, Data E-Klaim dan Casemix Index memakai [overlay pencarian bersama](../../design/report-progress.md#pemuatan-dashboard) saat menunggu respons. Agregat tersimpan hingga 120 detik menurut sesi, RS dan tahun, dibatalkan sesudah impor. Perbarui membaca ulang sumber. Pengelompokan SQL menghindari pengurutan hasil di DB, dengan urutan bulan dipertahankan di PHP. Dashboard UR memakai merah untuk seri Tarif RS. Sumbu tren CRR mengikuti rentang rasio terisi dan acuan 100% dengan ruang tambahan. Garis acuan memakai ketebalan 3 px.

| Alur | Titik masuk |
| --- | --- |
| Data dan dashboard | [Dashboard](../../../app/Modules/Ur/Controllers/Dashboard.php) dan [Dataeklaim](../../../app/Modules/Ur/Controllers/Dataeklaim.php) menyediakan data mentah, ringkasan, review dan tren di `ur/dashboard` serta `ur/dataeklaim`. |
| Review episode | [InternalReviewModel](../../../app/Modules/Ur/Models/InternalReviewModel.php) menyediakan `queue`, `trend`, `pendingTopupQueue`, dan `history`. [EpisodeReview](../../../app/Modules/Ur/Services/EpisodeReview.php) menyusun temuan internal dari data episode dan aturan terkait. |
| Audit | [Auditkoding](../../../app/Modules/Ur/Controllers/Auditkoding.php) menyediakan ringkasan, kasus, dan rincian sequencing. [Auditmedik](../../../app/Modules/Ur/Controllers/Auditmedik.php) memiliki halaman dan feed data terpisah. Referensi aturan ada di [Config](../../../app/Modules/Ur/Config/). |
| Analisis khusus | [Controllers](../../../app/Modules/Ur/Controllers/) dan [Models](../../../app/Modules/Ur/Models/) memuat AnalysTSL, CMI, biaya, LOS, tarif positif/negatif, severity, diagnosis, top-up, dan cohort layanan/kondisi tertentu. |

[Ur::importtxteklaim()](../../../app/Controllers/Ur.php) adalah handler impor legacy, di luar namespace modul. Tabel utama adalah `dt01_bpjs_ur_dt`; review juga membaca `dt01_bpjs_pending_klaim`, yang dipakai [Klaim](klaim.md). Analisis case mix memakai master `dt01_inacbg_casegroup_ms`, `dt01_inacbg_cmg_ms`, dan cost weight ranap/rajal. Model memakai koneksi default. Analisis umum memakai kode rumah sakit dan periode sesuai model. Formula CMI dan batas interpretasi temuan ada di [aturan bisnis](../business-rules.md).

Route `ur/<controller>` mengikuti login/grant. Impor bersama mengikuti izin package UR. [Views](../../../app/Modules/Ur/Views/) dan [aset UR](../../../public/assets/js/ur/) memuat dashboard, tabel, detail, dan grafik. Cakupan episode yang cocok master, kualitas impor, dan kinerja query pada dataset deployment belum diverifikasi.

Impor e-Klaim menghitung exception per baris sebagai gagal dan melanjutkan ke baris berikutnya. Log kegagalan menyimpan jenis kegagalan tanpa identifier klaim atau pesan exception mentah.

Data E-Klaim menampung hingga 100 baris per permintaan di memori halaman selama dua menit. Pagination dalam kelompok tersebut memakai data yang sudah dimuat. Pergantian filter dan Perbarui mengosongkan penampungan. Halaman di luar kelompok mengambil data berikutnya tanpa overlay layar penuh.

Analisis tarif positif dan negatif memakai satu controller `Tarif` pada `ur/tarif`. Tab memakai parameter `type=positif` (default) atau `type=negatif` yang divalidasi server, termasuk summary, cases, dan rawdata (POST). Model dan rumus tetap terpisah. Modul katalog bernama **Selisih Tarif**; dua modul lama beserta grant aksesnya telah dihapus dari katalog dan tabel akses, tanpa penambahan grant otomatis. Administrator memberikan izin baru melalui HR Akses. Tautan lama untuk ringkasan dan detail diarahkan ke controller baru dengan filter tahun/bulan/layanan setelah pemeriksaan izin modul baru.

Atas instruksi pengguna, akses Selisih Tarif telah dipindahkan dari cadangan grant Tarif Positif/Negatif: delapan grant sumber menjadi empat grant unik menurut group, organisasi, dan pengguna. Setiap grant baru disertai audit sebelum/sesudah; grant lain dipertahankan. Cadangan awal tidak diubah dan tersedia cadangan sebelum pemindahan akses. Pengguna tambahan tetap diatur melalui HR Akses.

Tabel per dokter Selisih Tarif Positif/Negatif ditampilkan bergantian melalui tab Rawat Jalan dan Rawat Inap. Filter layanan menyelaraskan tab aktif dan menonaktifkan tab di luar filter. Pada Semua layanan pengguna dapat berpindah tab; pencarian dan pagination tetap per tabel, dengan penyesuaian lebar DataTables sesudah panel ditampilkan. Tab mendukung panah kiri/kanan, Home, dan End.
