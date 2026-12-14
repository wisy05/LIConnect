<?php

namespace Database\Factories;

use App\Enums\PositionStatus;
use App\Models\Company;
use App\Models\InternshipPosition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipPosition>
 */
class InternshipPositionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'branch_id' => null,
            'position_title' => fake()->randomElement(['Software Engineer Intern', 'Data Analyst Intern', 'QA Intern']),
            'description' => fake()->paragraph(),
            'requirements' => fake()->sentence(),
            'vacancies' => 2,
            'allowance' => 800,
            'application_deadline' => now()->addMonth()->toDateString(),
            'position_status' => PositionStatus::Open,
            'start_date' => now()->addMonths(2)->toDateString(),
            'end_date' => now()->addMonths(8)->toDateString(),
        ];
    }
}
