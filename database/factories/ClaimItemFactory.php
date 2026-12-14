<?php

namespace Database\Factories;

use App\Models\ClaimItem;
use App\Models\ExpenseClaim;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClaimItem>
 */
class ClaimItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'claim_id' => ExpenseClaim::factory(),
            'item_type' => 'toll',
            'description' => 'Ayer Keroh ⇄ Juru',
            'amount' => 74.40,
        ];
    }
}
