<?php

namespace App\Support;

/**
 * Converts 1–5 criterion ratings into the overall /100 score and letter grade
 * shown on the supervisor evaluation form.
 */
class EvaluationScore
{
    public const MAX_RATING = 5;

    /**
     * Minimum score for each grade, highest first.
     *
     * @var array<string, int>
     */
    public const GRADES = [
        'A' => 90,
        'A-' => 85,
        'B+' => 80,
        'B' => 75,
        'B-' => 70,
        'C+' => 65,
        'C' => 60,
        'D' => 50,
        'E' => 0,
    ];

    /**
     * @param  array<string, int|string|null>  $ratings
     */
    public static function score(array $ratings, int $criteriaCount): int
    {
        if ($criteriaCount === 0) {
            return 0;
        }

        $total = array_sum(array_map('intval', array_filter($ratings, 'is_numeric')));

        return (int) round($total / ($criteriaCount * self::MAX_RATING) * 100);
    }

    public static function grade(int $score): string
    {
        foreach (self::GRADES as $grade => $minimum) {
            if ($score >= $minimum) {
                return $grade;
            }
        }

        return array_key_last(self::GRADES);
    }
}
