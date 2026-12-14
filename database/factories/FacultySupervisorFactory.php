<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\FacultySupervisor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FacultySupervisor>
 */
class FacultySupervisorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->role(UserRole::FacultySupervisor),
            'full_name' => 'Dr. '.fake()->name(),
            'faculty' => 'FTMK',
            'phone_no' => fake()->numerify('06-### ####'),
            'office' => 'Block B, Level 2',
        ];
    }
}
