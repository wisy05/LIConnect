<?php

namespace App\Http\Controllers\Supervisor\Concerns;

use App\Models\CompanySupervisor;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

/**
 * Shared lookups for the Company Supervisor portal: every intern
 * (placement) is scoped to the signed-in supervisor.
 */
trait ResolvesSupervisor
{
    protected function supervisor(Request $request): CompanySupervisor
    {
        return $request->user()->companySupervisor ?? abort(403, 'No company supervisor profile is linked to this account.');
    }

    /**
     * @return HasMany<Placement, CompanySupervisor>
     */
    protected function interns(Request $request): HasMany
    {
        return $this->supervisor($request)->placements();
    }

    /**
     * One of the supervisor's interns, or 404 when it belongs to someone else.
     */
    protected function intern(Request $request, int $placementId): Placement
    {
        return $this->interns($request)
            ->with(['student.user', 'company', 'branch', 'lecturer.user', 'application.position'])
            ->findOrFail($placementId);
    }

    /**
     * Restrict a LOGBOOK_ENTRY / evaluation query to the supervisor's interns.
     */
    protected function ownedByInterns(Builder $query, Request $request): Builder
    {
        return $query->whereHas('placement', fn (Builder $placement) => $placement->where('company_sv_id', $this->supervisor($request)->company_sv_id));
    }

    protected function positionTitle(Placement $placement): string
    {
        return $placement->application?->position?->position_title ?? 'Intern';
    }
}
