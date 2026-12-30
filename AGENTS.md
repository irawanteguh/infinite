# Infinite · Pedoman pengembangan

Infinite adalah platform modular rumah sakit untuk mutu, pelayanan, klaim, integrasi, dan administrasi. Visi **Infinite Spatial Intelligence** mengutamakan keterbacaan, keamanan data, dan efisiensi kerja. Modernisasi tampilan mempertahankan warna, logo, perilaku aplikasi, dan identitas modul.

## Mulai di sini

1. Klarifikasi tujuan, batas, dan kriteria selesai dari permintaan. Periksa `git status --short`, pedoman global dan `AGENTS.md` terdekat. Ikuti hierarki instruksi sistem, developer, dan pengguna. Laporkan konflik kode, dokumen, atau aturan bisnis sebelum mengubah perilaku tersebut.
2. Gunakan [indeks dokumentasi](docs/README.md), [knowledge base](docs/knowledge/README.md), lalu [katalog](docs/knowledge/modules.md). Untuk pengembangan gunakan skill `teguh-dev-workflow`, untuk data dan KPI `teguh-data-analysis`, keduanya jika relevan. Baca SKILL.md dan hanya rujukan yang perlu. Jika tidak tersedia, pakai panduan dan pola proyek. Laporkan referensi wajib yang hilang atau batas verifikasi. Jangan memasang skill atau dependensi tanpa izin.
3. Telusuri route, filter, controller, model, view, aset, dan pemanggil dengan `rg` atau `git grep`. Baca bagian terkait lebih dulu. Batasi output, hindari pembacaan berulang dan pemindaian luas, terutama vendor, node_modules, dump, backup, cache, log, dan aset generated. Periksa log selektif hanya untuk diagnosis. Jangan mengorbankan validasi.
4. Kerjakan perubahan minimum. Untuk tugas lintas modul, buat inventaris, kelompokkan risiko, dan catat progres tanpa data sensitif. Untuk tugas sederhana gunakan alur ringkas. Lanjutkan implementasi dan pengujian selama diizinkan. Bila terhambat, selesaikan pekerjaan independen yang aman.
5. Sinkronkan panduan, validasi, lalu tinjau diff. Hindari refactor dan perubahan konfigurasi di luar lingkup.

## Arsitektur dan kontrak

- [Arsitektur](docs/knowledge/architecture.md) · CodeIgniter 4.4.8, PHP sesuai Composer (jaga kompatibilitas 7.4), mPDF, Metronic/Bootstrap, jQuery. Verifikasi runtime dan dependensi aktual. HTTP masuk lewat `public/index.php`, CLI lewat `spark`.
- [Routing](docs/knowledge/routing.md) · ikuti namespace `Modules\` di `app/Modules/<Nama>`, kapitalisasi path aktual, pola HMVC, route eksplisit, verb, parameter dan alias. Cek filter serta pemanggil JS. Jangan menganggap method publik otomatis aman.
- Controller memvalidasi input dan izin server, mendelegasikan aturan kompleks ke service/library dan query ke model. View hanya menyajikan data, escape sesuai konteks. Ikuti penamaan, format, dan error handling setempat. Jangan menekan error atau memberi fallback yang mengubah makna data.
- Gunakan [komponen bersama](docs/knowledge/shared-components.md), helper dan aset lokal `public/assets/{css,js}/<modul>`. Cek auto-loader di head/script dan inisialisasi yang sudah ada sebelum menambah aset atau listener.
- [Integrasi](docs/knowledge/integrations.md) · pertahankan endpoint, method, payload, status, respons, dan autentikasi. Pakai timeout, log aman, retry terbatas hanya bila aman, idempotensi dan deduplikasi tervalidasi. Gunakan mock/sandbox. Jangan mengirim transaksi nyata tanpa persetujuan.

## Keamanan data

- Pertahankan [autentikasi, sesi, CSRF dan otorisasi](docs/knowledge/authentication.md). Untuk navigasi gunakan hasil tersaring `Modelrouting::menu()`. Periksa izin dan kepemilikan record di server untuk setiap aksi termasuk ekspor. Jangan percaya identifier request, hidden input, atau penyembunyian UI. Pertahankan isolasi group, organisasi, departemen, dan pengguna.
- Validasi tipe, format, rentang, panjang dan nilai input. Cegah XSS, injeksi, traversal, dan eksekusi unggahan. Verifikasi ukuran, MIME, ekstensi, nama dan lokasi file. Jangan menonaktifkan proteksi, menyimpan kredensial di frontend atau mengekspos rahasia, data pasien, payload, identitas, stack trace, atau data internal melalui log, screenshot, tes, dokumentasi, layanan luar maupun laporan.

## Database dan data integrity

- [Database](docs/knowledge/database.md) · pastikan koneksi, dialek, tabel, kolom, tipe, join, kunci dan constraint nyata. Bind nilai dinamis dan allowlist identifier. Hindari N+1, SELECT * yang tidak perlu, dan data berlebih. Agregasikan di DB, gunakan pagination bila relevan, periksa indeks dan execution plan untuk masalah performa. Gunakan transaksi dan rollback untuk operasi atomik. Jaga impor/sinkronisasi idempoten. Jangan menghapus duplikat secara asumtif atau membuat ulang kolom yang sengaja dihapus.
- [Aturan bisnis](docs/knowledge/business-rules.md) · verifikasi sumber, grain, filter, periode, tanggal, numerator, denominator, presisi, pembulatan, arah dan target. Bedakan kosong, null, nol dan belum dilaporkan. Periksa duplikasi, kardinalitas, kelengkapan dan rekonsiliasi agregat dengan sampel. Laporkan metode, asumsi dan keterbatasan.
- [Claim Intelligence](docs/audit/phase-02.md) mengelompokkan laporan di dalam halaman analitik. Navigasi aplikasi mengikuti dt01_gen_modules_ms melalui Modelrouting::menu(). Pertahankan grant per halaman sumber, pisahkan grain episode dan snapshot, serta cek kedua izin untuk analisis terkait.
- Selisih dan flag tarif e-Klaim wajib memakai kolom tersimpan di `dt01_bpjs_ur_dt`: `selisih_inacbg`, `flag_inacbg`, `selisih_idrg`, dan `flag_idrg` untuk pencarian, filter, tampilan, serta analisis terkait. Jangan menghitung ulang selisih atau menentukan flag dari tarif sumber dalam query pembacaan. Perhitungan dan pembaruan kolom hanya dilakukan pada alur Sync atau impor. Pertahankan null sebagai hasil yang belum tersedia, jangan mengubahnya menjadi nol atau flag Sama. Lihat [panduan UR](docs/knowledge/modules/ur.md).
- QI mengikuti [Achievement dan Status Capaian](docs/knowledge/business-rules.md#achievement-dan-status-capaian-pada-detail-indikator-unit) dan [operator target](docs/knowledge/business-rules.md#referensi-bersama-operator-target-qi). L → ≤, H → ≥ termasuk nol. Operator kosong atau tak didukung perlu informasi, tanpa asumsi tercapai. Periksa perbedaan Summary. Jangan mengubah rumus, pembulatan atau denominator nol tanpa izin.

## Infinite Spatial UI

- Sebelum menyentuh UI, baca [indeks desain](docs/design/README.md), [dasar tampilan](docs/design/foundations.md), [sistem spatial](docs/design/spatial-ui.md), CSS root dan panduan komponen terkait. Periksa Developer → Testing Page beserta view/CSS/JS untuk palet, judul, kartu, tabel, grafik, form, modal, loading dan beforeSend. Jika akses terbatas, gunakan source demo dan laporkan.
- Pertahankan Poppins, token, hierarki, kontras, fokus keyboard, label, dan responsivitas. Jangan ubah warna primer, sekunder, semantik, logo atau domain. Batasi CSS khusus pada halaman. Setiap halaman modul, kartu filter dan tabel memerlukan judul dan deskripsi terlihat.
- [Banner Betawi](docs/design/foundations.md#banner-betawi) memakai `app-geometric-banner app-module-banner` dan `app-banner-heading`. Pola garis ondel-ondel, Monas, Abang None dan kawung acak, rotasi ringan, overlay teal–emas milik geometric-banner.css. Jangan override di modul. Minimum 180 px mulai 768 px, 160 px di ponsel, radius 16 px, tinggi mengikuti isi. Heading kiri atas 32/26 px, 700, line-height 1.3, deskripsi 16/14 px, 1.7. Periksa pemotongan.
- [Checkbox](docs/design/foundations.md#checkbox) teal saat checked, indeterminate dan fokus. [Tab](docs/design/tabs.md) mengikuti REST API Collection dengan `nav nav-tabs app-nav-tabs`. [Filter](docs/design/filter-card.md) pertanyaan mengikuti PE Master Kuesioner, `app-filter-options`, `btn btn-sm app-filter-option` dan `aria-pressed`.
- [Tabel](docs/design/table-card.md) memakai `initDataTable()` sekali, lebar stabil, scroll lokal, dropdown jumlah baris terlihat penuh termasuk di modal. Pertimbangkan pemrosesan server untuk data besar. [Grafik](docs/design/charts.md) memakai library existing, Jan–Des dengan null saat tanpa data. Kelola instance saat refresh. Label dan nilai progres di atas kiri/kanan 600, 12 px, line-height 1.6, deskripsi di bawah 400.
- [Pesan](docs/design/messages.md) memakai theme-palette.css, label dan ikon sewarna teks. Badge light primary/info/success untuk informasi, kategori, aktif atau berhasil, warning untuk menunggu/perhatian, danger untuk gagal, ditolak atau nonaktif. Pertahankan warna domain. Tampilkan kosong, error dan [progres](docs/design/report-progress.md) yang benar, cegah submit ganda dan pulihkan loading.
- SATUSEHAT memakai satu [Environment di toolbar](docs/design/toolbar.md#environment-satusehat) untuk semua aksi. Modal **Response SATUSEHAT** memakai header teal soft, status HTTP dan [app-json-viewer](docs/design/messages.md#response-json-satusehat) berindentasi dengan nomor baris.
- 3D hanya sebagai peningkatan opsional. Prioritaskan aset lokal berlisensi dan geometri prosedural. Pisahkan scene dari data bisnis. Batasi DPR dan FPS, jeda saat tersembunyi, lepaskan resource, hormati reduced motion. Sediakan fallback dan uji tanpa WebGL. Animasi operasional minimal, tanpa menghalangi navigasi, tabel, form atau notifikasi. Jangan hubungkan visual dengan kredensial.

## Batas perubahan dan verifikasi

- Jaga perubahan pengguna. Jika bertabrakan dan tidak bisa digabung aman, minta arahan. Tanpa permintaan eksplisit jangan commit, push, pindah branch, merge, rebase, reset, clean atau force push. Verifikasi pemakaian sebelum menghapus file.
- Minta persetujuan untuk perubahan fundamental arsitektur, bisnis, kontrak API, skema, keamanan, identitas, dependensi, penghapusan fitur dan perluasan lingkup. Jangan ubah .env, kredensial, konfigurasi produksi, permission luas, data produksi, migrasi produksi, deploy atau restart layanan tanpa izin. Verifikasi target, runtime dan service, jelaskan dampak, backup serta rollback sebelum tindakan berisiko. Bedakan instruksi dan eksekusi.
- [Pengembangan](docs/knowledge/development.md) · gunakan data sintetis/anonim. Jalankan satu putaran validasi terarah yang relevan dengan perubahan, mencakup lint PHP, sintaks JS, atau tes fungsi sesuai kebutuhan. Jangan mengulang pengujian, menjalankan ulang suite, atau memperluas pengujian tanpa permintaan eksplisit pengguna. Gunakan hasil verifikasi yang sudah tersedia dan laporkan kegagalan atau keterbatasannya. [Review UI](docs/design/review-checklist.md) menjadi acuan pemeriksaan sesuai lingkup; bukan kewajiban menjalankan seluruh pengujian setiap kali ada perubahan.

### Pemeliharaan FAQ & Documentation

- Jangan memperbarui halaman FAQ, isi `app/Modules/Developer/Config/HelpGuides.php`, atau aset/controller FAQ tanpa permintaan eksplisit pengguna. Perubahan fitur tidak otomatis mengizinkan pembaruan FAQ. Jika pengguna meminta pembaruan FAQ, jelaskan tujuan, cara memakai, akses, filter/periode, dan perubahan perilaku sesuai lingkup permintaan. Dokumentasi teknis diperbarui hanya bila relevan dengan perubahan alur atau arsitektur; tidak perlu menyinkronkan FAQ secara otomatis.

### Kriteria selesai

- Jika referensi proyek diminta, perbarui AGENTS.md dan docs bersama. Tautkan rincian ke sumber tunggal, cek link dan sinkronkan standar desain bersama. Selesai saat lingkup terpenuhi, kontrak dan data terjaga, pengujian serta dokumen sesuai, `git diff --check` dan diff ditinjau. Laporkan ringkas file dan fungsi, keputusan, bukti statis, otomatis dan live, batas, risiko serta pekerjaan tersisa. Jangan klaim selesai bila ada blocker penting.
