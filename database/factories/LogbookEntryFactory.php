<?php

namespace Database\Factories;

use App\Enums\LogbookStatus;
use App\Models\LogbookEntry;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LogbookEntry>
 */
class LogbookEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'entry_date' => now()->toDateString(),
            'working_hours' => 8,
            'tasks_description' => fake()->sentence(),
            'skills_learned' => fake()->words(3, true),
            'entry_status' => LogbookStatus::Submitted,
            'submitted_at' => now(),
        ];
    }
}
