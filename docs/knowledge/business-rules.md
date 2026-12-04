# Aturan bisnis yang diterapkan

## Achievement dan Status Capaian pada detail Indikator Unit

Aturan berikut berlaku pada halaman `qi/indikatorunit?uuid=...`, untuk setiap periode sesuai frekuensi indikator. Aturan target nol mengikuti keputusan pengguna pada 1 Desember 2026. Sumber implementasi ada di [JavaScript Indikator Unit](../../public/assets/js/qi/indikatorunit.js).

### Achievement

Numerator dan denominator harus terisi. Nilai null atau kosong menghasilkan status **Belum diisi**. Nilai numerik nol merupakan isian yang valid.

Jika record memiliki nilai capaian tersimpan, halaman memakai nilai tersebut. Jika belum ada nilai tersimpan, halaman menghitung capaian dengan aturan berikut.

| Kondisi | Achievement |
| --- | --- |
| Numerator = 0 dan denominator = 0 | 100% |
| Denominator = 0 dan numerator bukan 0 | 0% |
| Denominator bukan 0 | `min(100, numerator / denominator × 100)` |

Achievement ditampilkan dengan dua angka desimal. Pemeriksaan target memakai nilai capaian sebelum pemformatan tampilan.

### Status Capaian

| Kondisi | Achieved |
| --- | --- |
| Target = 0 | Tetap mengikuti operator master L (≤) atau H (≥) |
| Target bukan 0 dan arah target `L` | Achievement ≤ target |
| Target bukan 0 dan arah target selain `L` pada implementasi detail saat ini | Achievement ≥ target |

Jika isian lengkap dan syarat Achieved tidak terpenuhi, status menjadi **Not Achieved**. Achieved memakai badge teal, sedangkan Not Achieved memakai merah soft.

| Target | Numerator | Denominator | Achievement | Status Capaian |
| --- | --- | --- | --- | --- |
| 0% | 0 | 0 | 100,00% | Achieved |
| 0% | 0 | 1 | 0,00% | Not Achieved |
| 0% | 1 | 1 | 100,00% | Achieved |
| 0% | 1 | 2 | 50,00% | Not Achieved |
| 0% | 1 | 0 | 0,00% | Not Achieved |
| 95%, arah H | 89,14 | 100 | 89,14% | Not Achieved |
| 95%, arah H | 95 | 100 | 95,00% | Achieved |
| 10%, arah L | 5 | 100 | 5,00% | Achieved |

### Cakupan dan perbedaan implementasi

Summary mengikuti operator master termasuk target nol; arah kosong atau selain L/H tidak dianggap memenuhi maupun masuk denominator evaluasi target.

## Referensi aturan lainnya

Rujukan di bawah menjelaskan perilaku implementasi. Definisi resmi, ketentuan regulator, serta kesesuaian klinis dan operasional membutuhkan konfirmasi pemilik domain.

| Area | Perilaku sumber |
| --- | --- |
| QI, agregasi | [SummaryModel::summaryRows()](../../app/Modules/Qi/Models/SummaryModel.php) menghitung rata-rata capaian per record bulan yang dinilai. Bulan tanpa record menghasilkan null untuk rata-rata. Kedua nilai yang dianggap nol memberi 100, penyebut nol di luar kondisi itu memberi 0, dan rasio lain dibatasi maksimum 100. Perhitungan pemenuhan target memiliki cabang target nol dan arah `L`. [SummaryreportModel](../../app/Modules/Qi/Models/SummaryreportModel.php) mengagregasi periode yang dipilih. |
| QI, input dan persetujuan | [IndicatorDeadline::allows()](../../app/Modules/Organization/Services/IndicatorDeadline.php) membuka input sejak awal bulan periode hingga akhir hari batas pada bulan berikutnya, dengan opsi perpanjangan. [Appindikator::updateapproval()](../../app/Modules/Organization/Controllers/Appindikator.php) mencatat status, aktor, dan waktu. |
| BPJS, pending | [PendingAnalytics::build()](../../app/Modules/Klaim/Services/PendingAnalytics.php) mempertahankan status sumber, membedakan nominal kosong dari nol, dan membandingkan bulan terbaru dengan bulan kalender sebelumnya jika ada datanya. Analytics menggambarkan snapshot pengajuan. |
| UR, CMI | [CasemixindexModel::monthlyCmi()](../../app/Modules/Ur/Models/CasemixindexModel.php) memakai rata-rata tertimbang cost weight INA-CBG berdasarkan jumlah episode yang cocok ke master layanan. Bulan berasal dari discharge date. `aggregate()` juga menghitung jumlah dan cakupan bobot iDRG positif secara terpisah. [EpisodeReview](../../app/Modules/Ur/Services/EpisodeReview.php) menghasilkan temuan peninjauan internal. |
| Coding | [Mastermdc](../../app/Modules/Ics/Controllers/Mastermdc.php) menangani master dan aturan coding. [Auditkoding](../../app/Modules/Ur/Controllers/Auditkoding.php) menyajikan temuan dari data episode. Buka sumber aturan sesuai fitur sebelum mengubah klasifikasi. |
| Risk | [RiskMatrix::assess()](../../app/Modules/Risk/Libraries/RiskMatrix.php) memetakan kemungkinan dan dampak 1–5 melalui tabel skor. Ambang penanganan pada metode ini adalah skor ≥12. `trend()` membandingkan skor monitoring dengan baseline. |
| Farmasi | [MasterobatModel::masterobat()](../../app/Modules/Farmasi/Models/MasterobatModel.php) menjumlahkan keluar stok aktif per obat dan per bulan untuk tahun saat ini menurut database. Ketiadaan agregat pemakaian tampil sebagai nol pada query ini. |
| PE dan CA | [PE](modules/pe.md) merujuk alur survei aktif dan laporan. [CA](modules/ca.md) merujuk jenis jawaban, skor, dan klasifikasi risiko instrumen. |
| SATUSEHAT | [SATUSEHAT](modules/satusehat.md) merujuk mapping dan alur submit, logging, dan rekonsiliasi. |

Target indikator, instrumen aktif, mapping kode yang terpasang, dan hasil hitung pada dataset deployment belum diperiksa.


Kepatuhan ketepatan waktu unit memakai waktu submit pertama (first_submitted_at), dengan toleransi sampai akhir hari berikutnya setelah akhir periode dalam zona Asia/Jakarta. Input tanggal 27 pada tanggal 28 masih tepat waktu; mulai tanggal 29 terlambat. Untuk Bulanan/Triwulanan/Semester/Tahunan, batas mengikuti deadline_day pengaturan organisasi pada bulan setelah bulan akhir periode. Jika tidak dibatasi pada pengaturan, periode nonharian dikecualikan dari evaluasi ketepatan waktu. Periode dinilai setelah toleransi berakhir. Persentase = tepat waktu / (tepat waktu + terlambat) × 100%. Data lama tanpa timestamp dan periode yang masih dibuka dikecualikan; frekuensi tidak valid ditampilkan terpisah. Edit tidak mengganti waktu submit pertama. Izin khusus pengisian mengikuti aturan organisasi yang ada dan tidak mengubah klasifikasi historis ketepatan waktu ini.

Pada kepatuhan waktu unit, periode belum diisi yang sudah melewati batas waktu langsung dihitung sebagai terlambat. Pengisian setelah tenggat tetap terlambat, sehingga perpindahan dari belum diisi ke terisi tidak memperbaiki status ketepatan waktunya.

## Status capaian pada daftar Indikator Unit

Pada tabel qi/indikatorunit, warna rerata capaian mengikuti target_capaian master: L berarti rerata ≤ target, H berarti rerata ≥ target, termasuk target nol. Perbandingan memakai angka sebelum pembulatan tampilan. Memenuhi memakai teal, tidak memenuhi merah; tanpa penilaian atau arah target valid memakai badge perhatian. Aturan ini menggantikan pembandingan ≥ untuk semua arah pada daftar; detail dan Summary mengikuti referensi bersama operator target QI di bawah.

## Referensi bersama operator target QI

Acuan tercapai adalah target_capaian master: L → ≤ dan H → ≥. Berlaku pada daftar/detail Indikator Unit, Summary/Departemen, perbandingan, serta laporan PDF. Bandingkan capaian sebelum pembulatan, termasuk target nol: 0,82% terhadap ≤ 0% tidak tercapai; 0% terhadap ≤ 0% tercapai. Rumus capaian numerator/denominator tetap terpisah dari evaluasi target. Tanpa nilai, tampilkan belum dinilai. Jika operator kosong, tampilkan badge perhatian “Operator target belum ditentukan”; nilai lain seperti R tidak diasumsikan L/H dan diinformasikan belum didukung. Jangan memberi status tercapai/tidak tercapai pada operator yang belum valid. Summary mengecualikannya dari denominator evaluasi target.
