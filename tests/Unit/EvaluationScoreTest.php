<?php

namespace Tests\Unit;

use App\Support\EvaluationScore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EvaluationScoreTest extends TestCase
{
    public function test_score_is_the_rating_total_as_a_percentage(): void
    {
        $ratings = ['a' => 4, 'b' => 5, 'c' => 4, 'd' => 3, 'e' => 5, 'f' => 4, 'g' => 5];

        $this->assertSame(86, EvaluationScore::score($ratings, 7));
    }

    public function test_missing_ratings_count_as_zero(): void
    {
        $this->assertSame(50, EvaluationScore::score(['a' => 5, 'b' => null], 2));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function grades(): array
    {
        return [
            'top' => [100, 'A'],
            'boundary A-' => [85, 'A-'],
            'just below A-' => [84, 'B+'],
            'fail' => [12, 'E'],
        ];
    }

    #[DataProvider('grades')]
    public function test_score_maps_to_grade(int $score, string $grade): void
    {
        $this->assertSame($grade, EvaluationScore::grade($score));
    }
}
