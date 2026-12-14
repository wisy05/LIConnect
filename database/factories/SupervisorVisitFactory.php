<?php

namespace Database\Factories;

use App\Enums\VisitMode;
use App\Enums\VisitStatus;
use App\Models\FacultySupervisor;
use App\Models\Placement;
use App\Models\SupervisorVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupervisorVisit>
 */
class SupervisorVisitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'lecturer_id' => FacultySupervisor::factory(),
            'visit_date' => now()->addWeek(),
            'visit_mode' => VisitMode::Physical,
            'visit_status' => VisitStatus::Scheduled,
            'distance_km' => 120,
        ];
    }
}
