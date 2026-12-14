<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CompanyBranch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyBranch>
 */
class CompanyBranchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'branch_name' => fake()->city().' branch',
            'address' => fake()->streetAddress(),
            'state' => fake()->randomElement(['Kuala Lumpur', 'Selangor', 'Johor', 'Penang', 'Melaka']),
            'is_hq' => false,
            'branch_status' => 'active',
        ];
    }
}
