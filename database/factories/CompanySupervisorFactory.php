<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\CompanySupervisor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanySupervisor>
 */
class CompanySupervisorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->role(UserRole::CompanySupervisor),
            'company_id' => Company::factory(),
            'full_name' => fake()->name(),
            'job_title' => 'Senior Software Engineer',
            'phone_no' => fake()->numerify('01#-### ####'),
        ];
    }
}
