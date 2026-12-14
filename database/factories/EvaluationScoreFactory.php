<?php

namespace Database\Factories;

use App\Models\EvaluationScore;
use App\Models\PerformanceEvaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvaluationScore>
 */
class EvaluationScoreFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'evaluation_id' => PerformanceEvaluation::factory(),
            'criteria_name' => 'technical',
            'score' => 4,
        ];
    }
}
