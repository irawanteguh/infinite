AGENTS.md — Infinite Project Guidelines
1. Prinsip Utama
- Infinite menggunakan CodeIgniter 4 dengan arsitektur modular. Verifikasi struktur dan dependensi aktual.
- Ikuti arsitektur, konvensi, dan pola implementasi proyek yang berlaku.
- Kerjakan perubahan sesuai ruang lingkup permintaan; gunakan solusi paling sederhana yang memenuhi kebutuhan.
- Gunakan kembali helper, library, service, komponen, dan shared utilities yang tersedia.
- Hindari refactoring, dependency baru, dan perubahan konfigurasi yang tidak diperlukan.
- Jangan mengubah aturan bisnis, rumus indikator, kontrak API, atau mekanisme otorisasi tanpa persetujuan.
- Utamakan correctness, keamanan, integritas data, maintainability, dan performa.
2. Prioritas Instruksi
- Ikuti instruksi sistem, developer, dan permintaan eksplisit pengguna sesuai hierarki yang berlaku.
- Instruksi proyek melengkapi global AGENTS.md; ikuti AGENTS.md yang lebih spesifik pada direktori terkait.
- Gunakan dokumentasi proyek dan skill relevan sebagai referensi implementasi.
- Verifikasi perilaku aktual pada source code; kode lama bukan otomatis standar yang benar.
- Jika dokumentasi, kode, dan aturan bisnis bertentangan, laporkan konflik. Minta persetujuan sebelum mengubah aturan bisnis atau keamanan.
3. Agent Workflow
1. Identifikasi tujuan, ruang lingkup, dan kriteria keberhasilan.
2. Periksa git status dan instruksi yang berlaku pada lokasi pekerjaan.
3. Temukan modul, route, controller, model, view, service, aset, dan dependensi terkait.
4. Baca dokumentasi dan skill secara selektif.
5. Verifikasi implementasi aktual, kontrak, dan dampak perubahan.
6. Implementasikan perubahan minimum yang diperlukan.
7. Jalankan validasi teknis dan pengujian relevan.
8. Sinkronkan FAQ dan dokumentasi yang terdampak.
9. Review git diff dan laporkan hasil.
   - Gunakan workflow ringkas untuk tugas sederhana dan rencana bertahap untuk tugas kompleks.
   - Jangan berhenti pada analisis jika pengguna meminta implementasi dan tidak ada blocker.
   - Jika ada blocker, selesaikan bagian aman yang independen dan laporkan sisanya.
   - Untuk audit lintas modul, buat inventaris terarah, kelompokkan pekerjaan, dan catat progres serta temuan agar tidak mengulang pemeriksaan.
4. Context & Token Efficiency
- Gunakan rg, git grep, atau pencarian terarah sebelum membaca file.
- Baca bagian file yang relevan terlebih dahulu; perluas jika dibutuhkan untuk memahami kontrak dan dampak.
- Hindari scanning seluruh repository kecuali diminta atau diperlukan.
- Jangan membaca ulang file yang tidak berubah jika konteks sebelumnya masih valid.
- Abaikan vendor, node_modules, cache, logs, backup, database dump, dan generated assets kecuali diperlukan.
- Jangan memuat seluruh dokumentasi desain atau references skill secara otomatis.
- Batasi output command; gunakan ringkasan, rentang baris, dan diff terarah.
- Hindari pengulangan command tanpa alasan dan output seluruh file pada laporan akhir.
- Untuk pekerjaan besar, simpan ringkasan progres yang relevan tanpa secrets atau data pasien.
- Jangan mengorbankan correctness, security, atau validation demi penghematan token.
5. Agent Skills
- teguh-dev-workflow: development, debugging, UI/UX, API, database, integrasi, deployment.
- teguh-data-analysis: analisis data, statistik, KPI, indikator, rekonsiliasi, pelaporan.
- Gunakan keduanya jika tugas mencakup development dan analisis data.
- Baca SKILL.md dan hanya references yang relevan.
- Jika skill tidak tersedia, gunakan dokumentasi dan konvensi proyek; laporkan jika memengaruhi hasil.
- Jangan menginstal skill atau dependency baru tanpa persetujuan.
6. Document Routing
Baca hanya referensi yang relevan dengan tugas. Verifikasi keberadaan file sebelum menggunakannya.
Jenis pekerjaan	Referensi
Arsitektur, modul, workflow, aturan bisnis	[Knowledge Base](docs/knowledge/README.md)
UI/UX dan komponen	[Design Index](docs/design/README.md)
Banner, tipografi, warna, layout	[Foundations](docs/design/foundations.md)
Tab	[Tabs](docs/design/tabs.md)
Filter	[Filter Card](docs/design/filter-card.md)
Tabel	[Table Card](docs/design/table-card.md)
Grafik dan dashboard	[Charts](docs/design/charts.md)
Badge, loading, feedback	[Messages](docs/design/messages.md)
Toolbar	[Toolbar](docs/design/toolbar.md)
Progres laporan	[Report Progress](docs/design/report-progress.md)
Review UI	[Review Checklist](docs/design/review-checklist.md)
Development, keamanan, testing	docs/development/README.md jika tersedia
Deployment dan operasional	docs/operations/README.md jika tersedia
Panduan pengguna	developer/faq dan HelpGuides.php


- Jika referensi wajib tidak tersedia, gunakan source terkait, pertahankan aturan eksplisit dokumen ini, dan laporkan referensi yang hilang.
- Jangan membuat struktur dokumentasi baru jika dokumen existing sudah mencukupi.
7. Knowledge Base & Documentation
- Mulai dari indeks docs/knowledge/README.md untuk konteks proyek dan pilih dokumen terkait.
- Verifikasi pengetahuan terhadap source code terkini sebelum implementasi.
- Perbarui dokumentasi terdampak ketika arsitektur, workflow, kontrak, atau aturan bisnis terverifikasi berubah.
- Jika pengguna meminta penambahan atau pembaruan referensi proyek, perbarui AGENTS.md dan dokumen terkait di docs/ dalam pekerjaan yang sama.
- Simpan instruksi inti dan tautan di AGENTS.md; simpan rincian pada dokumen rujukan.
- Hindari duplikasi, asumsi yang ditulis sebagai fakta, dan referensi rusak.
- Jangan menyimpan credentials, token, data pasien, atau informasi rahasia dalam dokumentasi.
8. FAQ & User Documentation
Halaman bantuan: developer/faq.
Komponen	Lokasi
Controller	app/Modules/Developer/Controllers/Faq.php
View	app/Modules/Developer/Views/v_faq.php
Konten	app/Modules/Developer/Config/HelpGuides.php
JavaScript	public/assets/js/developer/faq.js
CSS	public/assets/css/developer/faq.css


- Setiap perubahan fitur yang berdampak pada pengguna wajib memperbarui panduan modul dan FAQ terdampak dalam pekerjaan yang sama.
- Dokumentasikan tujuan, cara membuka dan menggunakan, filter/periode, persyaratan akses, dan perubahan perilaku yang terverifikasi.
- Tambahkan panduan modul baru; sesuaikan atau hapus panduan fitur yang berubah atau dihapus.
- Perubahan internal tanpa dampak pengguna tidak wajib mengubah FAQ; tetap perbarui knowledge base jika arsitektur atau workflow berubah.
- Gunakan bahasa Indonesia, komponen desain bersama, dan uraian singkat tanpa duplikasi atau data sensitif.
- Periksa kesesuaian panduan dengan kode dan validasi sintaks file FAQ yang diubah.
9. Arsitektur & Coding Standards
- Ikuti struktur controller, model, view, route, service, config, dan assets modul terkait.
- Pertahankan pemisahan tanggung jawab; jangan menempatkan query atau aturan bisnis kompleks pada view.
- Pertahankan kontrak API, format response, autentikasi, otorisasi, dan session.
- Gunakan helper, library, dan shared utilities existing sebelum membuat abstraksi baru.
- Gunakan penamaan, formatting, dan error handling yang konsisten dengan modul.
- Validasi input pada server; escape output sesuai konteks.
- Jangan menyembunyikan error dengan suppression atau fallback yang mengubah makna data.
- Verifikasi kompatibilitas PHP, framework, dan dependency aktual; jangan melakukan upgrade tanpa kebutuhan dan persetujuan.
10. Database & Data Integrity
- Verifikasi connection, tabel, kolom, tipe data, relasi, dan constraint aktual.
- Pertahankan isolasi group, organization, dan department sesuai otorisasi proyek.
- Gunakan query binding untuk nilai dinamis dan allowlist untuk identifier dinamis.
- Hindari N+1 query, SELECT * yang tidak diperlukan, dan pengambilan dataset berlebihan.
- Lakukan agregasi dataset besar pada database; gunakan pagination jika relevan.
- Periksa index dan execution plan ketika ada masalah performa.
- Gunakan transaksi dan rollback untuk operasi multi-step yang harus atomic.
- Pertahankan idempotency import, sinkronisasi, dan integrasi yang dapat dijalankan ulang.
- Verifikasi constraint dan strategi deduplikasi berdasarkan aturan bisnis; jangan menghapus duplikat secara asumtif.
- Pertahankan perbedaan null dan nol, presisi numerik, serta semantik tanggal dan periode.
- Jangan membuat ulang kolom yang sengaja dihapus.
- Verifikasi kompatibilitas SQL dengan MySQL, MariaDB, atau Oracle sesuai connection aktual.
- Jangan menjalankan perubahan destruktif, migration production, atau mutasi data production tanpa persetujuan.
- Gunakan data sintetis atau anonim untuk pengujian.
11. API & Integrasi
- Pertahankan endpoint, HTTP method, payload, response, status code, dan kontrak existing.
- Verifikasi authentication, authorization, validation, dan resource ownership pada server.
- Gunakan timeout, error handling, dan logging aman pada integrasi eksternal.
- Terapkan retry terbatas hanya jika aman; cegah duplikasi pada operasi non-idempotent.
- Jangan mengekspos token, credentials, payload sensitif, atau stack trace kepada pengguna.
- Gunakan mock atau sandbox untuk pengujian jika tersedia; jangan mengirim data pasien atau transaksi nyata tanpa persetujuan.
- Dokumentasikan perubahan kontrak dan dampak integrasi yang disetujui.
12. Analisis Data, KPI & Pelaporan
- Verifikasi definisi metrik, sumber data, grain, periode, filter, numerator, denominator, dan target.
- Jangan mengubah rumus, pembulatan, arah target, atau aturan denominator nol tanpa persetujuan.
- Perhitungan Achievement dan Status Capaian detail Indikator Unit mengikuti [referensi perhitungan QI](docs/knowledge/business-rules.md#achievement-dan-status-capaian-pada-detail-indikator-unit). Periksa cakupan dan perbedaan implementasi Summary sebelum menyelaraskan rumus lintas halaman.
- Bedakan data kosong, null, nol, dan data belum dilaporkan.
- Periksa duplikasi, join cardinality, kelengkapan, dan konsistensi agregasi.
- Rekonsiliasi total dengan sumber atau sampel yang relevan jika tersedia.
- Pertahankan definisi indikator dan aturan bisnis terverifikasi; jangan mengarang nilai atau hasil analisis.
- Laporkan asumsi, keterbatasan data, dan metode perhitungan yang relevan.
13. Desain Antarmuka
- Sebelum mengubah UI, baca docs/design/README.md, panduan komponen relevan, dan stylesheet terkait di public/assets/css/root/.
- Periksa Developer Testing Page untuk contoh tampilan dan interaksi komponen.
- Telusuri view, CSS, dan JavaScript demo untuk kartu, judul/deskripsi, palet, tabel, grafik, form, modal, loading, dan beforeSend.
- Jika browser atau halaman tidak tersedia, gunakan source demo dan laporkan batas live verification.
- Gunakan shared CSS, variabel warna, design tokens, dan komponen existing.
- Simpan aturan khusus halaman pada stylesheet modul; hindari duplikasi dan override global yang tidak diperlukan.
- Pertahankan font, warna, spacing, layout, visual hierarchy, responsive layout, dan aksesibilitas.
- Setiap halaman modul, kartu filter, dan kartu tabel wajib memiliki judul serta deskripsi singkat yang terlihat. Ikuti [Foundations](docs/design/foundations.md), [Filter Card](docs/design/filter-card.md), dan [Table Card](docs/design/table-card.md).
- Gunakan teal untuk checkbox terpilih, terpilih sebagian, dan fokus keyboard sesuai [panduan checkbox](docs/design/foundations.md#checkbox).
- Gunakan animasi proporsional; hormati preferensi reduced motion jika relevan.
- Perbarui panduan docs/design/ jika standar komponen bersama berubah.
13.1 Banner Modul
- Ikuti [Banner Betawi](docs/design/foundations.md#banner-betawi).
- Gunakan app-geometric-banner, app-module-banner, dan app-banner-heading sesuai fungsi.
- Gunakan aset dan overlay dari public/assets/css/root/geometric-banner.css; jangan override pola di stylesheet modul.
- Pertahankan ornamen garis ondel-ondel, Monas, Abang None, dan kawung, tersebar acak dengan rotasi ringan serta palet teal–emas.
- Pertahankan spesifikasi tinggi, radius, tipografi, dan posisi heading pada referensi bersama. Sampai kesesuaiannya diverifikasi, gunakan minimum tinggi 180 px pada lebar >= 768 px dan 160 px pada ponsel, radius 16 px, heading kiri atas, judul 32/26 px dengan weight 700 dan line-height 1.3, deskripsi 16/14 px dengan line-height 1.7. Tinggi mengikuti isi.
- Verifikasi keterbacaan dan pemotongan pada ponsel.
13.2 Tab & Filter
- Ikuti docs/design/tabs.md dengan acuan REST API Collection; gunakan nav nav-tabs app-nav-tabs untuk tab garis bawah teal.
- Filter pertanyaan mengikuti PE Master Kuesioner dan docs/design/filter-card.md.
- Gunakan app-filter-options, btn btn-sm app-filter-option, dan aria-pressed untuk pilihan aktif.
13.3 Tabel
- Ikuti docs/design/table-card.md dan gunakan initDataTable().
- Pastikan dropdown jumlah baris tampil utuh di luar batas kartu atau area scroll, termasuk modal.
- Pertahankan stabilitas lebar halaman dan tabel; cegah overflow halaman.
- Hindari inisialisasi DataTables berulang; gunakan server-side processing untuk dataset besar jika diperlukan.
13.4 Grafik & Dashboard
- Progress bar mengikuti [referensi progress bar](docs/design/charts.md#progress-bar): label utama di atas kiri dan nilai di atas kanan memakai ketebalan sama (600), ukuran 12 px, line-height 1.6; deskripsi normal (400) di bawah bar.
- Ikuti docs/design/charts.md dan gunakan library grafik existing.
- Grafik bulanan selalu menampilkan 12 bulan Jan–Des; bulan tanpa data menggunakan null.
- Pertahankan definisi metrik, periode, dan rumus indikator.
- Hindari duplikasi instance grafik; kelola lifecycle saat refresh atau pergantian filter.
13.5 Messages & Feedback
- Ikuti docs/design/messages.md dan palet bersama theme-palette.css.
- Gunakan badge badge-light-primary, badge badge-light-info, atau badge badge-light-success sesuai makna informasi, kategori, aktif, atau berhasil; badge badge-light-warning untuk menunggu/perhatian; badge badge-light-danger untuk gagal, ditolak, atau nonaktif.
- Sertakan label status; warna ikon mengikuti teks. Warna domain khusus mengikuti aturan bisnis terverifikasi.
- Pertahankan standar informasi, berhasil, gagal, data kosong, dan loading.
- Gunakan notifikasi existing; cegah submit berulang dan pulihkan state loading saat request selesai atau gagal.
14. Security, Authorization & Privacy
- Pertahankan authentication, authorization, session, dan CSRF protection.
- Terapkan permission dan resource ownership pada server untuk setiap operasi relevan.
- Jangan menganggap filter UI, hidden input, atau identifier request sebagai bukti hak akses.
- Cegah akses lintas group, organization, dan department melalui manipulasi identifier, termasuk endpoint export.
- Validasi tipe, format, panjang, rentang, dan nilai input; cegah SQL injection dan XSS.
- Validasi file upload, ukuran, MIME type, ekstensi, nama, dan lokasi penyimpanan; cegah path traversal dan eksekusi file upload.
- Jangan menonaktifkan kontrol keamanan untuk menyelesaikan error.
- Lindungi informasi pasien, data rumah sakit, credentials, token, dan secrets.
- Jangan menampilkan data sensitif pada log, output pengujian, screenshot, dokumentasi, atau laporan agent.
- Gunakan data sintetis atau anonim; jangan menyalin data sensitif ke layanan eksternal tanpa persetujuan yang sah.
15. Git & Workspace Safety
- Periksa git status --short sebelum perubahan dan review diff setelah perubahan.
- Pertahankan perubahan lokal pengguna; jangan membatalkan atau menimpa pekerjaan di luar scope.
- Jika perubahan lokal bertabrakan dengan pekerjaan, hindari overwrite dan minta arahan jika tidak dapat digabung dengan aman.
- Jangan menjalankan reset --hard, clean, force push, atau operasi destruktif tanpa persetujuan eksplisit.
- Jangan commit, push, merge, rebase, atau mengganti branch kecuali diminta.
- Jangan mengubah .env, credentials, konfigurasi production, atau dependency tanpa kebutuhan dan persetujuan yang sesuai.
- Jangan menghapus file hanya karena dianggap tidak digunakan tanpa verifikasi referensi dan dampaknya.
16. Deployment & Operations
- Verifikasi environment, versi runtime, konfigurasi server, dan service yang benar sebelum memberikan atau menjalankan perubahan operasional.
- Jangan restart service production, deploy, mengubah permission secara luas, atau menjalankan migration production tanpa persetujuan.
- Untuk perubahan berisiko, jelaskan dampak, kebutuhan backup, dan rollback sebelum eksekusi.
- Hindari permission berlebihan dan perubahan konfigurasi global yang tidak diperlukan.
- Bedakan instruksi deployment dari deployment yang benar-benar dijalankan.
17. Validation & Regression Testing
- Lakukan syntax validation pada file yang diubah, misalnya php -l untuk PHP.
- Jalankan pengujian relevan yang tersedia; periksa baseline jika ditemukan kegagalan yang mungkin sudah ada.
- Periksa route, permission, data isolation, input invalid, empty state, error state, dan kontrak response sesuai scope.
- Untuk database, verifikasi query dan hasil agregasi dengan cara aman; jangan menjalankan mutasi production sebagai pengujian.
- Untuk UI, periksa responsive layout, overflow, interaksi, loading, modal, dan lifecycle komponen yang terdampak.
- Periksa kemungkinan regression pada pemanggil shared component dan modul terkait.
- Validasi dokumentasi dan referensi yang diubah; review git diff --check dan diff terkait.
- Bedakan static validation, automated tests, live verification, dan pemeriksaan yang tidak dijalankan.
- Jangan mengklaim pengujian berhasil tanpa bukti; laporkan kegagalan, blocker, dan keterbatasan environment.
18. Definition of Done
Pekerjaan dinyatakan selesai jika, sesuai ruang lingkup:
- Permintaan telah diimplementasikan tanpa perubahan yang tidak relevan.
- Arsitektur, aturan bisnis, kontrak, keamanan, dan integritas data terjaga.
- UI mengikuti design system jika terdampak.
- Validasi sintaks dan pengujian relevan telah dilakukan atau keterbatasannya dijelaskan.
- FAQ, knowledge base, dan panduan desain terdampak telah disinkronkan.
- Perubahan lokal pengguna tetap terjaga dan git diff telah diperiksa.
- Risiko, asumsi, kegagalan pengujian, dan pekerjaan tersisa telah dilaporkan.
Jangan menyatakan pekerjaan selesai sepenuhnya jika persyaratan penting masih terblokir.
19. Pelaporan Hasil
Laporkan secara ringkas:
- Ringkasan perubahan dan alasan teknis penting.
- File yang diubah beserta fungsi perubahan.
- Hasil validasi aktual dan pemeriksaan yang belum dijalankan.
- Dokumentasi atau FAQ yang diperbarui jika relevan.
- Kendala, risiko, asumsi, dan tindak lanjut yang diperlukan.
Hindari menampilkan seluruh source code atau output command kecuali diminta. Jangan melakukan commit atau push tanpa permintaan pengguna.
## Response JSON SATUSEHAT

- Modal hasil API memakai judul **Response SATUSEHAT**, status HTTP, dan JSON berindentasi dengan nomor baris.
- Gunakan komponen bersama `app-json-viewer` sesuai [referensi response JSON](docs/design/messages.md#response-json-satusehat), dengan header modal teal soft.

## Pemilih Environment SATUSEHAT

- Pilihan Environment selalu berada di toolbar halaman SATUSEHAT dan dipakai bersama oleh seluruh aksi. Jangan menduplikasi select Environment dalam modal/form. Ikuti [referensi toolbar](docs/design/toolbar.md#environment-satusehat).

## Operator Target QI

Evaluasi dan tampilan target modul QI wajib mengikuti [referensi bersama operator target QI](docs/knowledge/business-rules.md#referensi-bersama-operator-target-qi): L → ≤, H → ≥, termasuk target nol. Operator kosong/tidak didukung harus diberi informasi dan tidak diasumsikan tercapai.
