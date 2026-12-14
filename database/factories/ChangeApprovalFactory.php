<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\ChangeApproval;
use App\Models\PlacementChangeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChangeApproval>
 */
class ChangeApprovalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_id' => PlacementChangeRequest::factory(),
            'user_id' => User::factory()->role(UserRole::FacultySupervisor),
            'approver_role' => 'faculty_supervisor',
            'decision' => RequestStatus::Pending,
        ];
    }
}
