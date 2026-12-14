<?php

namespace App\Http\Controllers\Student\Concerns;

use App\Models\Placement;
use App\Models\Student;
use Illuminate\Http\Request;

/**
 * Shared lookups for controllers in the Student portal.
 */
trait ResolvesStudent
{
    /**
     * The STUDENT profile of the signed-in account.
     */
    protected function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403, 'No student profile is linked to this account.');
    }

    /**
     * The student's live placement, or null when they are not placed yet.
     */
    protected function placement(Request $request): ?Placement
    {
        return $this->student($request)->currentPlacement()
            ->with(['company', 'branch', 'companySupervisor', 'lecturer'])
            ->first();
    }
}
