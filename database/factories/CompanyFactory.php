<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->role(UserRole::Company),
            'company_name' => fake()->company().' Sdn Bhd',
            'ssm_no' => fake()->unique()->numerify('2019010#####'),
            'industry' => 'Software',
            'address' => fake()->address(),
            'contact_email' => fake()->companyEmail(),
            'contact_no' => fake()->numerify('03-#### ####'),
            'website' => fake()->url(),
            'description' => fake()->paragraph(),
            'approval_status' => 'approved',
        ];
    }
}
