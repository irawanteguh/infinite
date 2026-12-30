# Penyimpanan hasil temuan Review E-Klaim

[UR](ur.md) · [Migrasi](../../../app/Modules/Ur/Database/2026-12-30-000005_CreateReviewFindings.php) · [Model hasil](../../../app/Modules/Ur/Models/ReviewFindingModel.php) · [Pemrosesan batch](../../../app/Modules/Ur/Models/InternalReviewModel.php)

## Sumber dan struktur

Dua tabel baru memisahkan catatan pemeriksaan episode dari detail temuan. `dt01_bpjs_ur_review_checks` menyimpan scope kode RS/provider/tahun/SEP, tanggal pulang, layanan, fingerprint sumber, versi aturan, waktu pemeriksaan, validitas, dan snapshot field episode untuk modal. Snapshot tidak menyimpan payload C2 atau field IN_SP/IN_SR/IN_SI/IN_SD; field tersebut hanya diperiksa pada sumber dan tercakup fingerprint. Tabel ini juga mencatat episode tanpa temuan agar jelas berbeda dari episode yang belum diperiksa.

`dt01_bpjs_ur_review_findings` menyimpan ID temuan, relasi check_id, kategori, kode aturan stabil, judul, catatan, entry_status top-up, status review petugas, pengguna terakhir dan waktu perubahan status. Relasi check_id memakai foreign key; setiap kode aturan unik per pemeriksaan. Tidak ada perubahan pada empat kolom selisih/flag tarif atau `synced`.

Identitas pemeriksaan mengikuti grain lama Review: satu SEP per RS/provider/tahun. Jika sumber memiliki beberapa baris untuk SEP yang sama, batch memakai tanggal pulang terbaru dengan urutan MRN sebagai pembeda berikutnya. Scope layanan pemeriksaan mengikuti pilihan pengguna. Pada data SEP lintas layanan yang tidak konsisten, hasil pemeriksaan terakhir menentukan snapshot; perbedaan data tersebut perlu direkonsiliasi pada sumber.

## Alur pengguna

Halaman Review dan tren hanya membaca hasil tersimpan dengan versi aturan saat ini dan is_current = 1. Tidak ada evaluator yang dipanggil ketika halaman dibuka. Antrean mempertahankan filter tahun, bulan, layanan, kategori dan pagination. Kategori top-up hanya memilih status Belum di entry; antrean gabungan tetap dapat memuat status top-up yang perlu diperiksa. History BAHV dibaca terpisah pada episode yang sedang ditampilkan. Tarif serta empat kolom selisih/flag pada modal disegarkan dari sumber untuk episode yang sama, tanpa menghitung ulang nilainya.

**Automated Flag** pada Data E-Klaim menjadi satu alur dua tahap: flag tarif, kemudian hasil temuan. POST `ur/dataeklaim/synctariffs` mode plan menyediakan batch tarif dan jumlah SEP per tahun untuk tahap temuan. Pilihan Belum/Sudah/Semua baris tetap membatasi tarif berdasarkan `synced`; pemeriksaan temuan mencakup semua episode valid tahun 2014 sampai tahun berjalan pada RS sesi dan memakai provider sesi, tanpa filter bulan/layanan/kategori halaman. Dengan demikian episode yang tarifnya sudah di-flag tetapi belum memiliki hasil temuan tetap diperiksa.

Tahap tarif memproses batch tanggal, lalu mode review memproses maksimal 100 baris sumber per batch dengan cursor SEP. Kedua tahap memakai satu progress bar dengan counter tarif dan temuan terpisah. Force Stop mencegah batch berikutnya pada kedua tahap. Tidak ada lagi tombol atau endpoint buildfindings terpisah; tautan dari Review membuka pilihan Automated Flag di Data E-Klaim. Hasil yang fingerprint dan versinya masih sama dipakai kembali. Versi menghitung hash evaluator EpisodeReview, CaseRuleModel, serta katalog Audit Koding, Top-up, PPK 1, dan Tumor. Batch yang telah selesai tetap tersimpan apabila tahap berikutnya gagal; `synced` hanya menandai tarif dan bukan bukti tahap temuan selesai. Menjalankan ulang Automated Flag akan memeriksa hasil temuan yang belum valid, termasuk saat tidak ada lagi baris tarif yang perlu diproses.

Setiap episode disimpan dalam transaksi terpisah. Pemeriksaan sumber dengan locking read sebelum penyimpanan menolak hasil apabila episode/BAHV berubah selama batch diproses. Hasil baru dengan sumber/versi berubah mulai pada status Belum ditinjau. Hasil yang tidak berubah mempertahankan status review. Snapshot dan hasil diperbarui secara atomik; tidak menghapus tarif atau klaim sumber.

Modal menyediakan status **Belum ditinjau**, **Sedang ditinjau**, dan **Selesai**. POST `ur/dataeklaim/reviewstatus` memvalidasi ID/status, login, CSRF, grant Data E-Klaim dan kepemilikan RS/provider. Hasil kedaluwarsa/versi lama tidak dapat diubah melalui endpoint status. Kolom reviewed_by/reviewed_at mencatat perubahan terakhir; ini bukan tabel histori seluruh perubahan status. Status review tidak mengubah flag tarif atau status klaim BAHV.

## Validitas hasil

Insert/update impor TXT e-Klaim mengubah is_current menjadi 0 untuk RS/SEP terkait, lalu menghitung dan menyimpan hasil baru bagi provider sesi di dalam transaksi impor yang sama. Scope provider lain tetap kedaluwarsa. Impor BAHV menandai hasil provider/SEP terkait kedaluwarsa. Penyimpanan sumber dan invalidasi berada dalam satu transaksi. Hasil kedaluwarsa disembunyikan sampai pemeriksaan otomatis impor atau Automated Flag selesai. Perubahan versi evaluator/katalog otomatis tidak cocok dengan hasil lama. Perubahan SQL langsung atau aplikasi lain di luar alur impor tidak otomatis diketahui: jalankan Automated Flag setelah perubahan tersebut. Fingerprint temuan hanya meliputi identitas/periode episode, input evaluator klinis/koding/top-up, dan history BAHV; nilai tarif dan empat flag tarif tidak tercakup. Bila input aturan dan versi sama setelah impor ulang, status review sebelumnya dipertahankan. Perubahan tarif saja tidak mereset status review.

Tren hanya mencakup episode yang sudah diperiksa dan masih valid, termasuk episode tanpa temuan sebagai cakupan pemeriksaan. Bulan belum diperiksa tidak dianggap nol temuan. Tidak ada perhitungan ulang aturan ketika membaca grafik. Hasil belum diperiksa/kedaluwarsa tidak membuktikan bahwa episode bebas temuan.

## Penerapan dan batas verifikasi

Setelah persetujuan eksplisit pengguna dan uji terarah lulus, migrasi telah dijalankan pada database produksi pada sesi penerapan ini. Pemeriksaan metadata sebelum migrasi memastikan kedua tabel belum ada; manifest kondisi awal disimpan lokal dengan akses terbatas. Tidak membuat wrapper command permanen. Hanya file migrasi ini yang dijalankan. Migrasi membuat tabel/indeks dan relasi baru; tidak melakukan backfill, tidak mengubah tarif atau menjalankan evaluator. Rollback menghapus kedua tabel hasil Review saja dan akan menghilangkan status review yang sudah disimpan; karena itu rollback memerlukan persetujuan tersendiri dan cadangan jika tabel sudah terisi.

Satu putaran lint PHP/JS selesai. Fixture `tests/ur/review-findings.php` menguji penyimpanan, scope, reuse hasil, status, invalidasi, dan rollback menggunakan SQLite in-memory. Pengujian awal mengungkap perbedaan jenis exception pada write failure dan flag transaksi gagal CI4.4 yang masih bertahan sesudah rollback manual. Setelah koreksi, uji ulang terarah yang disetujui pengguna lulus **29 pemeriksaan**, termasuk kelanjutan proses setelah rollback, pipeline build/reuse, dan invalidasi impor e-Klaim/BAHV.

Migrasi produksi telah terverifikasi: dua tabel InnoDB dengan total 22 kolom, indeks scope RS/provider/tahun/status/SEP, unique check_id/rule_code, dan foreign key check_id. Pemeriksaan metadata awal pascamigrasi sempat memakai ekspektasi jumlah kolom yang keliru (23); dikoreksi menjadi 22, kemudian diverifikasi secara read-only tanpa mengulang migrasi. Kedua tabel berisi nol baris setelah penerapan. Tidak ada pemeriksaan episode produksi, perubahan tabel klaim sumber, atau verifikasi browser atas fitur penyimpanan ini. File skrip eksekusi/verifikasi sementara dihapus setelah selesai; file migrasi Database tetap dipertahankan. FAQ tidak diperbarui.

## Flagging saat impor TXT e-Klaim

Jalur insert dan update melalui Modelur memperbarui tarif sumber, empat kolom selisih/flag tarif, `synced`, invalidasi hasil lama, dan pemeriksaan temuan provider sesi secara atomik per baris. Evaluator dipakai ulang dalam satu request impor. Hasil Review memakai snapshot episode terbaru pada grain RS/provider/tahun/SEP seperti pemeriksaan manual. Gagal menyimpan temuan membatalkan seluruh perubahan baris; baris berikutnya tetap dapat diproses. Tidak ada pengiriman eksternal atau perubahan skema pada pembaruan ini.

Impor dengan tanggal pulang kosong/tidak valid tetap mempertahankan makna sumber: flag tarif diperbarui, hasil lama ditandai kedaluwarsa, dan pemeriksaan temuan bertahun tidak dibuat karena periode tidak boleh diasumsikan. Bila penyimpanan Review belum dipasang pada lingkungan lain, impor lama tetap dapat menyimpan sumber/flag tarif; pengisian temuan memerlukan kedua tabel Review.

Validasi pembaruan impor: satu putaran lint empat file PHP serta fixture Review lulus **39 pemeriksaan** di SQLite in-memory. Tambahan mencakup insert/update dengan kedua flagging, pelestarian status review saat tarif berubah, penghapusan temuan yang sudah terselesaikan oleh perubahan input, rollback gabungan sumber/flag/temuan, dan kelanjutan impor setelah kegagalan transaksi bertingkat. Tidak menjalankan impor nyata di produksi.
