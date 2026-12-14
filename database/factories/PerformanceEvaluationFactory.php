<?php

namespace Database\Factories;

use App\Enums\EvaluationStatus;
use App\Models\CompanySupervisor;
use App\Models\PerformanceEvaluation;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PerformanceEvaluation>
 */
class PerformanceEvaluationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'company_sv_id' => CompanySupervisor::factory(),
            'performance_score' => 86,
            'strengths' => fake()->sentence(),
            'improvements' => fake()->sentence(),
            'job_offer' => 'full-time',
            'evaluation_status' => EvaluationStatus::Submitted,
        ];
    }
}
