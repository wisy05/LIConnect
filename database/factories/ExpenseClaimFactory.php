<?php

namespace Database\Factories;

use App\Enums\ClaimStatus;
use App\Models\ExpenseClaim;
use App\Models\SupervisorVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseClaim>
 */
class ExpenseClaimFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visit_id' => SupervisorVisit::factory(),
            'claim_amount' => 120,
            'claim_status' => ClaimStatus::Pending,
        ];
    }
}
