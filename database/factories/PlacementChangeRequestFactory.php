<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\Placement;
use App\Models\PlacementChangeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlacementChangeRequest>
 */
class PlacementChangeRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'change_type' => 'branch',
            'justification' => fake()->sentence(),
            'supporting_document' => 'changes/TransferLetter.pdf',
            'effective_date' => now()->addWeeks(2)->toDateString(),
            'request_status' => RequestStatus::Pending,
        ];
    }
}
