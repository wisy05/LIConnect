<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\CompanyRequest;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyRequest>
 */
class CompanyRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'company_name' => fake()->company().' Sdn Bhd',
            'ssm_no' => fake()->numerify('2023010#####'),
            'industry' => 'Robotics',
            'address' => fake()->address(),
            'contact_person' => fake()->name(),
            'contact_email' => fake()->companyEmail(),
            'contact_no' => fake()->numerify('03-#### ####'),
            'reason' => fake()->sentence(),
            'request_status' => RequestStatus::Pending,
        ];
    }
}
