# Komponen bersama

Banner header modul memakai `app-geometric-banner app-module-banner` dengan tinggi minimum 180 px pada desktop/tablet dan 160 px pada ponsel. Detail cakupan dan perilaku isi ada di [standar tinggi banner](../design/foundations.md#tinggi-banner-modul).

Gunakan [panduan desain](../design/README.md) dan [Testing Page](../../app/Modules/Developer/Views/v_testingpage.php) untuk pola visual.

| Keperluan | Pemilik dan cara menemukan |
| --- | --- |
| Layout | [dashboard-light-aside.php](../../app/Views/template/dashboard-light-aside.php) untuk layout bersidebar dan [dashboard-light-blank.php](../../app/Views/template/dashboard-light-blank.php) untuk layout ringkas. [head.php](../../app/Views/template/head.php) dan [script.php](../../app/Views/template/script.php) mengatur bundle global serta aset halaman berdasarkan segmen URI. |
| Gaya dan tabel | [CSS root](../../public/assets/css/root/) memuat palet, tabel, filter, tipografi, dan progres. [filterdatatables.js](../../public/assets/js/root/filterdatatables.js) menyediakan `initDataTable(tableSelector, searchSelector, pageLength, options)` serta persiapan kartu tabel. Periksa inisialisasi otomatis sebelum menambah inisialisasi manual. |
| Modal, Select2, tanggal | [modalscroll.js](../../public/assets/js/root/modalscroll.js) menginisialisasi Select2 dalam modal ketika `shown.bs.modal`; [datepicker.js](../../public/assets/js/root/datepicker.js) meningkatkan input tanggal; [viewdocument.js](../../public/assets/js/root/viewdocument.js) mendelegasikan klik `.btn-view-document`. Modal domain disimpan di direktori modul atau [app/Views/modal](../../app/Views/modal/). |
| AJAX dan status | Modul memakai AJAX jQuery dengan kontrak lokal. [loadingmessage.js](../../public/assets/js/root/loadingmessage.js) menyediakan `showDataLoading()` untuk [pencarian layar penuh](../design/report-progress.md#pemuatan-dashboard) dan `showActionLoading()` untuk tindakan yang mengubah data. [Panduan pesan](../design/messages.md) merujuk pola visual. |
| Chart dan format | [monthlycharts.js](../../public/assets/js/root/monthlycharts.js) membungkus ApexCharts saat tersedia. [amchart.js](../../public/assets/js/root/amchart.js) menyediakan `renderWordCloud()`, dan [chart.js](../../public/assets/js/root/chart.js) menyediakan antara lain `renderChartStackedBar()` dan `renderUrDonut()`. [desimal.js](../../public/assets/js/root/desimal.js) menyediakan `todesimal()`. |
| Ekspor dan impor | [downloadexcel.js](../../public/assets/js/root/downloadexcel.js) menyediakan `exportToExcel()` dan `exportTableToExcel()` dengan SheetJS. [Register::export()](../../app/Modules/Risk/Controllers/Register.php) membuat CSV server-side. [ur.js](../../public/assets/js/root/ur.js) dan [bahv.js](../../public/assets/js/root/bahv.js) memproses file dan mengirim batch header/baris JSON ke handler masing-masing. |
| PDF | [QI Summaryreport](../../app/Modules/Qi/Controllers/Summaryreport.php) dan [PE Dashboard](../../app/Modules/Pe/Controllers/Dashboard.php) memakai mPDF dan view laporan masing-masing. |
| Identitas dan organisasi | [system_helper.php](../../app/Helpers/system_helper.php) menyediakan `generateuuid()`, `encodedata()`, dan `decodedata()`. [Routingsystem](../../app/Libraries/Routingsystem.php) membangun navigasi, [DepartmentModel](../../app/Modules/Organization/Models/DepartmentModel.php) menangani master unit, dan [ModuleAccess](../../app/Libraries/ModuleAccess.php) menangani grant serta menu. |

Pemuatan bundle, perilaku dropdown, dan render PDF bergantung pada layout serta aset deployment. Periksa halaman terkait pada browser ketika mengubah komponen tersebut.

Badge status lintas modul memakai palet teal, kuning, dan merah di theme-palette.css. PE dan NTI memakai kelas badge-light untuk status. Badge khusus pada UR, Klaim, dan Operasional Sistem memakai variabel palet bersama. Warna matriks risiko dan simulasi mengikuti definisi domainnya.

Header modal standar memakai teal soft dari theme-palette.css. Referensi warna dan struktur tersedia pada docs/design/messages.md bagian Header modal.

Daftar yang menampilkan avatar memakai `app_avatar_file()` atau `app_with_avatar_files()` untuk memilih foto yang tersedia di direktori avatar publik atau `blank.png`. Pemeriksaan berkas dilakukan sekali per ID dalam request. JavaScript memakai nama berkas dari respons melalui `appAvatarUrl()` dan memuat avatar tabel secara bertahap. `renderteam()` memakai peta foto yang disediakan server untuk anggota yang ditampilkan. [Helper PHP](../../app/Helpers/system_helper.php) · [Renderer bersama](../../public/assets/js/root/renderui.js)

## Pusat bantuan dan FAQ

`developer/faq` memakai katalog aktif `Modelrouting::allMenus()` untuk tree menu/submodul; label katalog dipertahankan. Dokumentasi dapat dibaca tanpa grant halaman tujuan, tetapi tautan Buka halaman dan Buka modul mengikuti `ModuleAccess`. Otorisasi server halaman tujuan tetap berlaku.

- Controller: `app/Modules/Developer/Controllers/Faq.php`; hierarki, panduan, penjelasan analitik, dan metadata screenshot: `app/Modules/Developer/Config/HelpGuides.php`.
- Tree terbuka saat awal; Buka semua/Tutup semua mengatur cabang. Pemilihan menu menampilkan panduan kelompok terkait dengan konteks menu dan tautan tujuan sesuai izin. Panduan kelompok bukan petunjuk khusus setiap submenu; menu tanpa panduan diberi informasi tersendiri.
- Pencarian mencocokkan isi panduan dan nama submenu. Reset menghapus pencarian, pilihan, dan hash. Navbar artikel menautkan bagian dengan hash; scrollspy menandai bagian yang sedang dibaca. Hash bagian dapat dibuka langsung dan memulihkan artikel setelah filter.
- Bagian analitik menjelaskan sumber, grain, filter, rumus, data kosong, dan contoh sintetis untuk QI, PE, CMI UR, Pending, CA, Risk, dan Farmasi. Penjelasan tidak mengganti aturan perhitungan aplikasi. Rujukan pemilik: QI `SummaryModel`/JS `indikatorunit`, PE `SkmReportModel`/`DashboardModel`, UR `CasemixindexModel`, Klaim `PendingAnalytics`, CA `DashboardModel`, Risk `RiskMatrix`, Farmasi `MasterobatModel`.
- Screenshot kontrol aktual disimpan di `public/assets/media/help/`; hanya area kontrol yang tidak memuat identitas pasien/akun. Panah merah berupa overlay SVG pada view, dengan caption dan teks alternatif. Tambahkan metadata di `HelpGuides::visuals()` setelah memverifikasi gambar; jangan menggunakan screenshot yang memuat token, identitas, atau tabel pasien. Screenshot menunjukkan kontrol pada saat pengambilan, bukan jaminan isi data/periode deployment.
- Layout tree sticky di desktop, tinggi dibatasi dan bertumpuk di layar kecil. Navbar artikel tetap terlihat saat menggulir. Stylesheet/JavaScript khusus halaman berada di `public/assets/css/developer/faq.css` dan `public/assets/js/developer/faq.js`.

## Infinite Spatial Launcher

[Routingsystem](../../app/Libraries/Routingsystem.php) memproyeksikan menu berizin yang memiliki route ke [partial launcher](../../app/Views/template/launcher.php). Tidak ada pembacaan katalog kedua untuk launcher. Modal memakai pencarian lokal dan link server, mengikuti status aktif. [shell.js](../../public/assets/js/root/shell.js) hanya aktif pada layout aside. Panel notifikasi memberi informasi jaringan browser, tanpa klaim kesehatan server. Lihat [panduan spatial](../design/spatial-ui.md).
