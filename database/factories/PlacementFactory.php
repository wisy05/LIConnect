<?php

namespace Database\Factories;

use App\Enums\PlacementStatus;
use App\Models\Company;
use App\Models\Placement;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Placement>
 */
class PlacementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'company_id' => Company::factory(),
            'start_date' => '2026-09-01',
            'end_date' => '2027-02-14',
            'placement_status' => PlacementStatus::Active,
        ];
    }
}
