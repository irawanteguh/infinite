<?php

namespace Modules\Ur\Config;

/** Display guidance only: never evaluates episodes or changes stored findings. */
class ReviewGuidance
{
    public static function parameters(): array
    {
        return [
            'data' => 'Diagnosis (DIAGLIST) dan prosedur (PROCLIST).',
            'koding' => 'Diagnosis utama/sekunder, prosedur, jenis layanan, INA-CBG, dan jam ventilator.',
            'klinis' => 'Jenis layanan, diagnosis/prosedur, LOS, severity (SL), dan indikator ICU.',
            'topup' => 'INA-CBG, layanan, diagnosis utama/sekunder, prosedur, IN_SP/IN_SR/IN_SI/IN_SD, dan data tambahan C2 sesuai aturan.',
            'klaim' => 'SEP, kode provider sesi, status dan alasan verifikasi pada riwayat BAHV.',
        ];
    }

    public static function auditCodingReferences(): array
    {
        $rules = json_decode(file_get_contents(APPPATH . 'Modules/Ur/Config/auditkoding.json'), true, 512, JSON_THROW_ON_ERROR);
        $references = [];
        foreach ($rules as $index => $rule) {
            $references[] = [
                'number' => $index + 1,
                'primary' => trim($rule['primary'] ?? ''),
                'secondary' => trim($rule['secondary'] ?? ''),
                'procedure' => trim($rule['procedure'] ?? ''),
                'description' => trim($rule['description'] ?? ''),
                'recommendation' => trim($rule['recommendation'] ?? ''),
                'active' => trim($rule['primary'] ?? '') !== '' || trim($rule['procedure'] ?? '') !== '',
            ];
        }
        return $references;
    }

    public static function category(string $category): array
    {
        $guides = [
            'data' => [
                'reason' => 'Diagnosis atau prosedur belum terisi pada data episode. Kelengkapan perlu dikonfirmasi terhadap dokumentasi pelayanan; prosedur kosong tidak otomatis berarti ada tindakan yang belum dicatat.',
                'actions' => ['Cocokkan DIAGLIST dan PROCLIST dengan dokumentasi episode.', 'Konfirmasi diagnosis akhir dan tindakan yang benar-benar dilakukan kepada petugas terkait.', 'Lengkapi atau koreksi sumber hanya berdasarkan dokumentasi yang sudah dikonfirmasi.'],
            ],
            'koding' => [
                'reason' => 'Data episode cocok dengan pola pada aturan Review Koding atau katalog Audit Koding. Pola ini memerlukan pemeriksaan dokumentasi, bukan keputusan otomatis bahwa kode salah.',
                'actions' => ['Baca judul dan catatan hasil pemeriksaan untuk menentukan pola koding yang ditandai.', 'Cocokkan diagnosis utama/sekunder, prosedur, layanan, dan parameter terkait dengan dokumentasi episode.', 'Tinjau rekomendasi aturan bersama petugas koding sebelum memutuskan koreksi.'],
            ],
            'klinis' => [
                'reason' => 'Data episode cocok dengan pola peninjauan klinis pada panduan. Temuan meminta konfirmasi dokumentasi dan tidak menetapkan diagnosis atau ketidaksesuaian pelayanan secara otomatis.',
                'actions' => ['Cocokkan pola pada judul temuan dengan data episode dan catatan hasil pemeriksaan.', 'Tinjau catatan klinis, pemeriksaan penunjang, serta dokumentasi pelayanan yang berkaitan.', 'Konfirmasikan perbedaan kepada petugas terkait sebelum memperbarui data.'],
            ],
            'topup' => [
                'reason' => 'Episode cocok dengan katalog top-up dan hasil tersimpan menunjukkan belum di-entry atau masih perlu diperiksa. Kecocokan katalog merupakan kandidat, bukan kepastian hak pembayaran top-up.',
                'actions' => ['Baca status entry dan rekomendasi pada catatan hasil pemeriksaan.', 'Cocokkan INA-CBG, layanan, diagnosis, dan prosedur dengan persyaratan aturan yang ditandai.', 'Periksa IN_SP/IN_SR/IN_SI/IN_SD sesuai aturan; untuk alteplase atau kantong darah periksa data tambahan C2, dan untuk implant tertentu periksa IN_SP bersama IN_SR.', 'Konfirmasi bukti serta kelengkapan entry pada sumber sebelum memutuskan tindak lanjut top-up.'],
            ],
            'klaim' => [
                'reason' => 'Riwayat BAHV pada SEP yang sama memuat status PENDING/TIDAK LAYAK atau alasan Prosedur Berulang/Prosedur Slitlamp. Riwayat dibatasi provider akun dan tidak otomatis menggambarkan kondisi episode saat ini.',
                'actions' => ['Buka Riwayat BAHV dan periksa tanggal, status, alasan, serta catatan verifikasinya.', 'Cocokkan riwayat pada SEP yang sama dengan dokumen dan tindak lanjut episode saat ini.', 'Konfirmasi apakah alasan historis masih relevan atau sudah ditindaklanjuti; jangan menyamakan status historis dengan keputusan klaim saat ini.'],
            ],
        ];
        return $guides[$category];
    }

    public static function finding(array $finding): array
    {
        $guide = self::category($finding['category']);
        $specific = [
            'Diagnosis kosong' => [
                'Diagnosis kosong setelah spasi dibersihkan, termasuk nilai null. Pemeriksaan diagnosis episode belum dapat dilakukan secara lengkap.',
                ['Periksa diagnosis akhir pada dokumentasi episode.', 'Konfirmasikan diagnosis yang belum tercatat, lalu lengkapi DIAGLIST berdasarkan dokumentasi.'],
            ],
            'Prosedur kosong' => [
                'Prosedur kosong setelah spasi dibersihkan, termasuk nilai null. Perlu dipastikan apakah memang tidak ada tindakan atau pencatatannya belum lengkap.',
                ['Periksa catatan tindakan yang benar-benar dilakukan.', 'Jika ada tindakan terdokumentasi yang belum tercatat, konfirmasikan kode dan lengkapi PROCLIST; jangan menambahkan prosedur tanpa bukti.'],
            ],
            'Kode gejala sebagai diagnosis utama' => [
                'Kode R00–R99 digunakan sebagai diagnosis utama. Kelompok ini mencakup gejala, tanda, dan hasil pemeriksaan abnormal; tinjau diagnosis akhir untuk memastikan pemilihan diagnosis utama. Penanda ini tidak otomatis berarti kode salah.',
                ['Cocokkan diagnosis utama dengan diagnosis akhir yang didokumentasikan dokter.', 'Tinjau bukti pendukung untuk memastikan apakah diagnosis yang lebih spesifik sudah ditetapkan.'],
            ],
            'Urutan diagnosis I10 perlu diperiksa' => [
                'I10 tercatat sebagai diagnosis utama dengan I67.8 atau I69.3 sebagai diagnosis sekunder. Kombinasi ini ditandai untuk peninjauan urutan diagnosis sesuai dokumentasi episode.',
                ['Cocokkan urutan I10 dan I67.8/I69.3 dengan diagnosis akhir serta dokumentasi episode.', 'Konfirmasikan urutan yang sesuai bersama petugas koding sebelum mengubah kode.'],
            ],
            'Diagnosis terkait ventilasi perlu ditinjau' => [
                'Terdapat tindakan 96.70, 96.71, atau 96.72 tanpa diagnosis J96 atau Z99.1 pada data episode. Kesesuaian tindakan dan dokumentasi diagnosis perlu ditinjau.',
                ['Periksa catatan tindakan ventilasi dan diagnosis yang mendasarinya.', 'Konfirmasikan kelengkapan dokumentasi diagnosis; jangan menambahkan J96 atau Z99.1 hanya karena tindakan ventilasi tercatat.'],
            ],
            'Kode dan jam ventilator perlu ditinjau' => [
                'Pada rawat inap, kode 96.71 dengan jam ≥ 96, kode 96.72 dengan jam < 96, jam kosong/nol, atau kedua kode bersamaan memicu peninjauan.',
                ['Cocokkan catatan waktu penggunaan ventilator dengan jam yang dicatat pada episode.', 'Periksa kode 96.71/96.72 dan kemungkinan pencatatan keduanya; konfirmasikan perbedaan sebelum koreksi.'],
            ],
            'Episode dengan indikator ICU' => [
                'Indikator ICU terisi selain 0. Temuan ini menandai episode untuk pemeriksaan kesesuaian catatan ICU dengan data pelayanan.',
                ['Cocokkan indikator ICU dengan catatan pelayanan ICU.', 'Periksa kelengkapan serta kesesuaian data ICU pada episode.'],
            ],
            'Pola diagnosis dan tindakan tumor' => [
                'Diagnosis utama dan prosedur cocok dengan kombinasi pada katalog tumor. Catatan aturan tersimpan menjelaskan bagian yang perlu ditinjau.',
                ['Baca rekomendasi katalog pada catatan hasil pemeriksaan.', 'Cocokkan diagnosis utama dan prosedur dengan dokumentasi episode, lalu konfirmasikan kesesuaiannya.'],
            ],
            'LOS rawat inap kurang dari 2 hari' => [
                'Episode rawat inap memiliki LOS < 2 hari. Durasi singkat memicu peninjauan indikasi rawat inap dan dokumentasi kepulangan, bukan keputusan otomatis bahwa rawat inap tidak sesuai.',
                ['Cocokkan tanggal masuk, tanggal pulang, dan LOS episode.', 'Periksa indikasi rawat inap serta dokumentasi kepulangan.'],
            ],
            'Lama rawat dan severity perlu ditinjau' => [
                'Episode rawat inap memiliki severity I dengan LOS > 7 hari atau severity III dengan LOS < 4 hari. Kombinasi tersebut memicu peninjauan bersama dokumentasi episode.',
                ['Cocokkan severity dan LOS yang tercatat.', 'Tinjau perkembangan klinis dan dokumentasi yang mendasari lama rawat serta severity.'],
            ],
            'Pola DM dan tindakan ventilasi' => [
                'Pada rawat inap, data memuat pola E11.9 bersama tindakan 96.71 atau 96.72. Kombinasi diagnosis dan tindakan perlu dikonfirmasi terhadap dokumentasi.',
                ['Tinjau dokumentasi diagnosis DM dan tindakan ventilasi.', 'Konfirmasikan kelengkapan diagnosis serta alasan tindakan yang sudah didokumentasikan.'],
            ],
            'Pola pneumonia atau infeksi saluran napas' => [
                'Diagnosis J12–J18 atau J22 tercatat pada episode rawat inap. Pola ini memicu pemeriksaan dokumentasi dan pemeriksaan penunjang yang mendasari diagnosis.',
                ['Cocokkan diagnosis dengan dokumentasi klinis dan hasil pemeriksaan penunjang.', 'Tinjau catatan diagnosis akhir dan konfirmasikan perbedaan kepada petugas terkait.'],
            ],
            'Audit Medik · J22 dengan severity I' => [
                'Episode rawat inap memuat J22 dengan severity I dan LOS tersedia. Peninjauan mempertimbangkan kondisi klinis, lama rawat, dan bukti penunjang; catatan tersimpan menyesuaikan LOS episode.',
                ['Cocokkan J22, severity I, dan LOS pada data episode.', 'Periksa perkembangan klinis, pemeriksaan penunjang, dan dokumentasi diagnosis akhir sesuai catatan hasil pemeriksaan.'],
            ],
            'Pola malnutrisi dengan LOS kurang dari 7 hari' => [
                'Pada rawat inap, data memuat pola Disease-Related Malnutrition E40–E45 dengan LOS < 7 hari. Pola ini meminta pemeriksaan bukti penilaian gizi dan dokumentasi diagnosis.',
                ['Tinjau hasil penilaian gizi dan dokumentasi diagnosis.', 'Cocokkan bukti tersebut dengan kode serta lama rawat episode.'],
            ],
        ];
        if (isset($specific[$finding['title']])) {
            [$guide['reason'], $guide['actions']] = $specific[$finding['title']];
        } elseif ($finding['category'] === 'klinis' && strpos($finding['title'], 'PPK 1 · ') === 0) {
            $guide['reason'] = 'Diagnosis utama cocok dengan katalog PPK 1. Catatan aturan tersimpan memberikan rekomendasi peninjauan untuk pola tersebut.';
            $guide['actions'] = ['Baca rekomendasi PPK 1 pada catatan hasil pemeriksaan.', 'Cocokkan diagnosis utama dan dokumentasi pelayanan dengan rekomendasi katalog; konfirmasikan hasil bersama petugas terkait.'];
        }
        $guide['actions'][] = 'Catat hasil peninjauan sesuai prosedur kerja, lalu perbarui Status review.';
        return $guide;
    }
}
