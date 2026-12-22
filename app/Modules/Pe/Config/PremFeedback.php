<?php

namespace Modules\Pe\Config;

class PremFeedback
{
    public const FIELDS = [
        'most_satisfying' => 'Yang paling membuat puas',
        'needs_improvement' => 'Yang perlu kami perbaiki',
    ];

    public const MAX_LENGTH = 4000;
    public const CLOUD_WORDS = 'akses administrasi aman antrian antre antrean apotek arahan alat asuransi bantuan biaya '
        . 'baik bagus berisik bersih bingung cepat jelas jadwal jarak kamar kebersihan kecepatan kejelasan keramahan '
        . 'kenyamanan ketepatan ketertiban keluarga kecewa komunikasi konsultasi kotor lampu lambat lama luas mahal '
        . 'makanan membantu memuaskan minuman mudah nyaman obat panas parkir pembayaran pendaftaran pendamping '
        . 'pengambilan pengawasan penjelasan pemeriksaan peralatan perawatan pengecekan perawat dokter sopan '
        . 'poli profesional prosedur ramah respons responsif ringkas rujukan ruang rusak sampah sejuk sesak '
        . 'singkat sulit tanggap tepat terlambat terjangkau tersedia tertib toilet transparan tunggu tindakan '
        . 'transportasi urutan waktu wc kursi tempat tidur bangsal lantai antreannya cepatnya kebersihannya '
        . 'ramahnya informatif informasi instruksi pelayanan penanganan pemulangan pulang infus laboratorium '
        . 'radiologi hasil berkas formulir tanda loket fasilitas nyaman puas buruk kasar ribet bising dingin '
        . 'kesiapan keterlambatan ketanggapan koordinasi sigap perhatian praktik '
        . 'cemas gelisah senang sedih takut tenang khawatir lega marah capek kesal lelah '
        . 'sad happy anxious calm relieved worried afraid upset disappointed satisfied comfortable '
        . 'helpful friendly clean slow fast noisy confusing waiting appointment medicine doctor nurse service'
        // Known synthetic response used to verify the improvement word cloud.
        . ' dasd';

    public static function validate(array $input): array
    {
        $feedback = [];
        foreach (self::FIELDS as $field => $label) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > self::MAX_LENGTH) {
                throw new \InvalidArgumentException($label . ' harus berupa teks maksimal ' . self::MAX_LENGTH . ' karakter.');
            }
            $value = trim($value);
            $feedback[$field] = $value === '' ? null : $value;
        }
        return $feedback;
    }
}
