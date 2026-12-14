<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Administrator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Administrator>
 */
class AdministratorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->role(UserRole::Admin),
            'full_name' => fake()->name(),
            'faculty' => 'FTMK',
        ];
    }
}
