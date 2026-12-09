<?php
namespace App\Services;

/**
 * Pure attendance maths (no database), so it is easy to unit test.
 */
final class AttendancePlanner
{
    public static function percentage(int $present, int $total): float
    {
        return $total > 0 ? round($present * 100 / $total, 1) : 0.0;
    }

    /**
     * For $present out of $total classes and a required $minPercent:
     *  - miss: how many more classes can be missed while staying at or above the minimum
     *  - need: how many classes must be attended in a row to reach the minimum (null = impossible, min is 100%)
     * @return array{miss:int, need:int|null}
     */
    public static function plan(int $present, int $total, float $minPercent): array
    {
        if ($total === 0 || $minPercent <= 0) {
            return ['miss' => 0, 'need' => 0];
        }
        if ($present * 100 >= $minPercent * $total) {
            // largest m with present / (total + m) >= min  =>  m <= present*100/min - total
            return ['miss' => max(0, (int)floor($present * 100 / $minPercent - $total)), 'need' => 0];
        }
        if ($minPercent >= 100) {
            return ['miss' => 0, 'need' => null];
        }
        // smallest n with (present + n) / (total + n) >= min
        return ['miss' => 0, 'need' => (int)ceil(($minPercent * $total - 100 * $present) / (100 - $minPercent))];
    }

    /** One plain-English sentence for the student. */
    public static function advice(int $present, int $total, float $minPercent): string
    {
        if ($total === 0) {
            return '';
        }
        $plan = self::plan($present, $total, $minPercent);
        $min = rtrim(rtrim(number_format($minPercent, 1, '.', ''), '0'), '.');
        if ($plan['need'] === null) {
            return 'Attend every class';
        }
        if ($plan['need'] > 0) {
            return 'Attend the next ' . $plan['need'] . ' class(es) in a row to reach ' . $min . '%';
        }
        return $plan['miss'] > 0
            ? 'You can miss ' . $plan['miss'] . ' more class(es) and stay at ' . $min . '%'
            : 'Do not miss the next class';
    }
}
