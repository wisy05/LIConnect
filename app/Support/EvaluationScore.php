<?php

namespace App\Support;

class EvaluationScore
{
    public const MAX_SCORE = 110;

    /**
     * Grade thresholds are provisional percentage thresholds.
     * Confirm the official thresholds with the faculty.
     */
    public const GRADES = [
        'A'  => 90,
        'A-' => 85,
        'B+' => 80,
        'B'  => 75,
        'B-' => 70,
        'C+' => 65,
        'C'  => 60,
        'D'  => 50,
        'E'  => 0,
    ];

    /**
     * Calculate the raw total from the selected rubric marks.
     */
    public static function score(array $ratings): int
    {
        return (int) array_sum(
            array_map(
                'intval',
                array_filter($ratings, 'is_numeric')
            )
        );
    }

    /**
     * Convert the raw score into a percentage for grade calculation.
     */
    public static function percentage(int $score): float
    {
        return ($score / self::MAX_SCORE) * 100;
    }

    /**
     * Determine the grade based on the percentage.
     */
    public static function grade(int $score): string
    {
        $percentage = self::percentage($score);

        foreach (self::GRADES as $grade => $minimum) {
            if ($percentage >= $minimum) {
                return $grade;
            }
        }

        return 'E';
    }
}