<?php
namespace App\Services;

use App\Core\ValidationException;

/**
 * Helpers for clock times ("09:00", "09:00:00") used by bookings and the timetable.
 */
final class TimeRange
{
    /** Normalise "9:5", "09:05" or "09:05:00" to "09:05:00". */
    public static function normalise(string $time): string
    {
        if (!preg_match('/^(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?$/', trim($time), $m)) {
            throw new ValidationException('Enter the time as HH:MM.');
        }
        $h = (int)$m[1]; $i = (int)$m[2]; $s = (int)($m[3] ?? 0);
        if ($h > 23 || $i > 59 || $s > 59) {
            throw new ValidationException('Enter a valid time of day.');
        }
        return sprintf('%02d:%02d:%02d', $h, $i, $s);
    }

    /** True when [aStart, aEnd) and [bStart, bEnd) share at least one minute. Touching ranges do not overlap. */
    public static function overlaps(string $aStart, string $aEnd, string $bStart, string $bEnd): bool
    {
        $aStart = self::normalise($aStart); $aEnd = self::normalise($aEnd);
        $bStart = self::normalise($bStart); $bEnd = self::normalise($bEnd);
        return $aStart < $bEnd && $bStart < $aEnd;
    }

    /** Weekday abbreviation used by the timeslots table (Mon … Sun) for a Y-m-d date. */
    public static function weekday(string $date): string
    {
        return date('D', strtotime($date));
    }
}
