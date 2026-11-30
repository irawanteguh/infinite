<?php

namespace Modules\Qi\Libraries;

class AssessmentPeriod
{
    public static function periods($frequency, $year)
    {
        $frequency = mb_strtolower(trim((string) $frequency));
        if ($frequency === '') {
            throw new \InvalidArgumentException('Frekuensi pelaporan belum terisi atau tidak cocok dengan master frekuensi. Lengkapi frekuensi pada Master Indikator.');
        }
        $year = (int) $year;
        if ($year < 1900 || $year > 2200) {
            throw new \InvalidArgumentException('Tahun periode tidak valid.');
        }
        $periods = [];
        if ($frequency === 'harian') {
            $date = new \DateTimeImmutable($year . '-01-01');
            while ((int) $date->format('Y') === $year) {
                $periods[] = ['key' => $date->format('Y-m-d'), 'month' => $date->format('m'), 'label' => $date->format('d/m/Y')];
                $date = $date->modify('+1 day');
            }
            return $periods;
        }
        $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $steps = ['bulanan' => 1, 'triwulanan' => 3, 'triwulan' => 3, 'semester' => 6, 'tahunan' => 12, 'tahun' => 12];
        if (!isset($steps[$frequency])) {
            throw new \InvalidArgumentException('Frekuensi pelaporan belum didukung. Periksa master indikator.');
        }
        $step = $steps[$frequency];
        for ($end = $step; $end <= 12; $end += $step) {
            $label = $months[$end - 1];
            if ($step > 1) {
                $names = [3 => 'Triwulan', 6 => 'Semester', 12 => 'Tahun'];
                $label = $names[$step] . ' ' . ($step === 12 ? $year : ($end / $step)) . ' (' . $months[$end - $step] . '–' . $months[$end - 1] . ')';
            }
            $key = sprintf('%02d', $end);
            $periods[] = ['key' => $key, 'month' => $key, 'label' => $label];
        }
        return $periods;
    }
}
