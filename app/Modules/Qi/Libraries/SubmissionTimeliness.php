<?php
namespace Modules\Qi\Libraries;

class SubmissionTimeliness
{
    public static function cutoff(array $period, $year, $deadlineDay = null)
    {
        $zone = new \DateTimeZone('Asia/Jakarta');
        if (strlen($period['key']) > 2) {
            return (new \DateTimeImmutable($period['key'], $zone))->setTime(0, 0)->modify('+2 days');
        }
        if ($deadlineDay === null) return null;
        return \Modules\Organization\Services\IndicatorDeadline::cutoff($year, $period['month'], $deadlineDay, $zone);
    }

    public static function status(array $period, $year, $submitted, $hasValue, \DateTimeImmutable $now, $deadlineDay = null)
    {
        $cutoff = self::cutoff($period, $year, $deadlineDay);
        if ($cutoff === null || $now < $cutoff) return 'pending';
        if (!$hasValue) return 'missing';
        if (!$submitted) return 'unknown';
        return new \DateTimeImmutable($submitted, new \DateTimeZone('Asia/Jakarta')) < $cutoff ? 'ontime' : 'late';
    }
}
