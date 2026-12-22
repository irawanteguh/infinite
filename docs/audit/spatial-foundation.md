# Phase 01 · Discovery, audit dan rencana implementasi

16 Desember 2026 · pemeriksaan source pada main dengan working tree awal bersih. [Peta](../knowledge/architecture.md) · [katalog](../knowledge/modules.md) · [warna dan komponen](../design/spatial-ui.md) · [hasil](phase-01-report.md).

## Bukti dan batas

Inventaris file langsung dalam 18 modul mencakup 75 controller, 67 model, 105 view, 5 service dan 17 library PHP. Tidak ditemukan lapisan Entities per modul. Verifikasi silang menggunakan referensi view, nama model, tabel pada source, filter, konfigurasi dan dokumen masing-masing. Jumlah ini bukan daftar hak pengguna. Pemeriksaan detail difokuskan pada batas template, Auth, Developer, Welcome dan HR. Tidak memeriksa setiap cabang aturan klinis atau skema deployment.

Chrome lokal pada 1366 × 768 menampilkan halaman publik dan Testing Page dengan katalog, organisasi dan akun sintetis. Baseline halaman awal memuat 52 resource, sekitar 8,82 MB decoded, termasuk pustaka laporan yang tidak digunakan. Landing lama mengutamakan kartu simulasi grafik, login mengalokasikan 70% lebar ke diagram dan 30% ke form. Contoh tabel, form, badge, Select2, toolbar dan modal tetap menjadi rujukan. Tidak ada layanan notifikasi pengguna aktif dalam header yang diperiksa.

## Temuan terurut

| Prioritas | Bidang dan bukti awal | Tindakan |
| --- | --- | --- |
| Critical | Tidak teridentifikasi pada jalur uji terbatas. | Pertahankan verifikasi izin dan sesi sebagai syarat rilis. |
| High | Menu menyertakan ancestor. Jika launcher membaca allMenus langsung, daftar dapat berbeda dari izin controller. Modul HR dan Welcome punya kebijakan khusus. | Hanya proyeksikan entri ber-route dari hasil navigation terfilter. Uji ancestor tanpa grant, status nonaktif dan pengguna biasa. |
| High | script.php dan head.php mendeteksi login sekaligus mencari aset menurut URI. Alias sign dapat memasang dua handler submit. Reset form awal dapat menghapus autofill. | Jalur aset tunggal dan uji satu POST. Pertahankan kode respons dan redirect. |
| High | CSRF global dikomentari di Filters.php. Keberadaan field tidak membuktikan verifikasi per aksi. SignModel::datasession memakai interpolasi ID dari akun. Fallback ApiRouter tercantum tanpa class lokal terkait. | Kajian backend terpisah dengan pemilik keamanan. Tidak mengubah policy, endpoint atau query pada Phase 01. |
| Medium | Dua navigasi dari Routingsystem, anchor demo di logo mobile, dropdown berisi organisasi statis, tautan contoh, toggle tema ke demo. Pemicu div sulit diakses lewat keyboard. | Pertahankan menu dinamis, perbaiki tombol, gunakan organisasi sesi dan aksi yang benar-benar ada. |
| Medium | time() pada aset halaman, bundle penuh dan CDN SheetJS pada halaman publik. Poppins memakai sumber luar. | Batasi dependensi Auth, gunakan mtime. Nilai opsi hosting font dan SheetJS berlisensi pada fase berikut. |
| Medium | Teks kecil di pratinjau dan panel login, latar ornamen ramai, ruang untuk form terbatas. Banner modul memiliki kontrak visual tersendiri. | Pisahkan scene publik dari banner operasional, pertahankan pratinjau sintetis dan diagram interaktif, jaga fokus dan tinggi input. |
| Medium | Aturan compact-layout dan typography menggunakan selector spesifik dan !important. Overflow pada kartu dapat memotong Select2 dan aksi. | Scope ke shell, pertahankan scroll lokal, uji overlay dan breakpoint. Hindari transform pada parent fixed setelah transisi. |
| Low | Pesan loading, gagal dan kosong memiliki pemilik berbeda (SweetAlert, DataTables, Bootstrap). | Pakai status dan helper yang sudah ada, tambahkan permukaan serta skeleton tanpa menimpa pesan bisnis. |
| Future Improvement | Nama folder bervariasi kapitalisasi, dispatcher berulang, globs root, dua jalur baca katalog dan grant. | Uji deployment case-sensitive dan ukur query sebelum konsolidasi lintas modul. |

## Keputusan arsitektur dan rencana

1. **Layout tetap server-rendered.** Tambah token di CSS root dan style shell pada dashboard-light-aside, head, header, aside, toolbar, user, footer. Pertahankan drawer, ukuran layout Metronic, breadcrumb, modal, sessiontimeout dan helper. Uji daftar panjang, filter, popup, pagination dan sidebar.
2. **Launcher memakai data yang sama dengan navigasi.** Tambah proyeksi ringan pada Routingsystem, partial Bootstrap modal tanpa endpoint atau query tambahan. Filter teks lokal, fokus dan Escape melalui modal. Jangan menyalin katalog publik Auth ke launcher.
3. **WebGL lokal tanpa dependency baru.** Dua view Auth berbagi partial dan renderer geometri parametrik, material GLSL, proyeksi, interaksi, pengendali kualitas, fallback dan disposal. Beban terbatas pada dua halaman. Tidak diperlukan model pihak luar, Three.js, GSAP atau bundler untuk bentuk ini. Gunakan tombol jeda, batas resolusi dan frame, pause di luar viewport. Login hanya mengirim nama state melalui DOM.
4. **Validasi terisolasi.** Bandingkan screenshot dan metrik, periksa reduced motion, tanpa WebGL, context loss, AJAX, respons gagal/sukses, logout, akses ditolak dan menu. Gunakan CLI PHP, Node dan browser lokal. Catat hasil serta keterbatasan di laporan. Rollback UI harus mengembalikan template, aset dan proyeksi launcher sebagai satu perubahan. Tidak ada migrasi.

## Audit dokumentasi

Pertahankan audit lama sebagai bukti historis. Selaraskan referensi Welcome yang masih menyebut log pribadi, uraian ganda layar gangguan akses, penjelasan login lama, kapitalisasi RestAPI, versi runtime dan asumsi document root. Konsolidasikan aturan warna dan motion di panduan desain. Peta direktori melengkapi arsitektur lama, matriks per modul melengkapi artikel pemilik tanpa menyalin rincian perhitungan.
