<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;
use App\Support\Lookups;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->role(UserRole::Student),
            'matric_no' => fake()->unique()->numerify('B0325#####'),
            'full_name' => fake()->name(),
            'programme' => fake()->randomElement(Lookups::programmeCodes()),
            'phone_no' => fake()->numerify('01#-### ####'),
            'cgpa' => fake()->randomFloat(2, 2.5, 4),
            'session' => '2026/2027',
        ];
    }
}
