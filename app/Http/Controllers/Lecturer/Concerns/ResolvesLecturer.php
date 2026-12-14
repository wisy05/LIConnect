<?php

namespace App\Http\Controllers\Lecturer\Concerns;

use App\Enums\LogbookStatus;
use App\Models\FacultySupervisor;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

/**
 * Shared lookups for the Lecturer portal: students are the placements
 * assigned to the signed-in faculty supervisor.
 */
trait ResolvesLecturer
{
    protected function lecturer(Request $request): FacultySupervisor
    {
        return $request->user()->lecturer ?? abort(403, 'No faculty supervisor profile is linked to this account.');
    }

    /**
     * @return HasMany<Placement, FacultySupervisor>
     */
    protected function placements(Request $request): HasMany
    {
        return $this->lecturer($request)->placements();
    }

    /**
     * One of the lecturer's students (by placement), or 404.
     */
    protected function placement(Request $request, int $placementId): Placement
    {
        return $this->placements($request)
            ->with(['student.user', 'company', 'branch', 'companySupervisor', 'application.position'])
            ->findOrFail($placementId);
    }

    /**
     * "Company · Branch" label used across the portal.
     */
    protected function location(Placement $placement): string
    {
        return $placement->company->shortName().' · '.($placement->branch?->branch_name ?? '—');
    }

    /**
     * Logbook progress as a share of the 120-day target.
     */
    protected function logbookProgress(Placement $placement): int
    {
        $entries = $placement->relationLoaded('logbookEntries')
            ? $placement->logbookEntries->where('entry_status', '!=', LogbookStatus::Draft)->count()
            : $placement->logbookEntries()->where('entry_status', '!=', LogbookStatus::Draft)->count();

        return min(100, (int) round($entries / 120 * 100));
    }
}
