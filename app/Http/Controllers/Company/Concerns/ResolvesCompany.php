<?php

namespace App\Http\Controllers\Company\Concerns;

use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyBranch;
use App\Models\CompanySupervisor;
use App\Models\InternshipPosition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Shared lookups for controllers in the Company portal. Everything is
 * scoped to the company whose HR account is signed in.
 */
trait ResolvesCompany
{
    protected function company(Request $request): Company
    {
        return $request->user()->company ?? abort(403, 'No company is linked to this account.');
    }

    /**
     * Applications to the company's positions. The ids are looked up first because
     * the positions may live in another database than APPLICATION.
     *
     * @return Builder<Application>
     */
    protected function applicationsTo(Company $company): Builder
    {
        return Application::query()->whereIn('position_id', $company->positions()->pluck('position_id'));
    }

    /**
     * Set applications_count on each position (withCount cannot cross databases).
     *
     * @param  Collection<int, InternshipPosition>  $positions
     * @return Collection<int, InternshipPosition>
     */
    protected function withApplicationCounts(Collection $positions): Collection
    {
        $counts = Application::query()
            ->whereIn('position_id', $positions->modelKeys())
            ->selectRaw('position_id, COUNT(*) as total')
            ->groupBy('position_id')
            ->pluck('total', 'position_id');

        return $positions->each(fn (InternshipPosition $position) => $position->setAttribute('applications_count', (int) ($counts[$position->position_id] ?? 0)));
    }

    /**
     * @return array<int, string> branch_id => name (active branches only)
     */
    protected function branchOptions(Company $company): array
    {
        return $company->branches()->where('branch_status', 'active')->orderByDesc('is_hq')->orderBy('branch_name')
            ->get()->mapWithKeys(fn (CompanyBranch $branch): array => [$branch->branch_id => $branch->branch_name.($branch->is_hq ? ' (HQ)' : '')])
            ->all();
    }

    /**
     * @return array<int, string> company_sv_id => name
     */
    protected function supervisorOptions(Company $company): array
    {
        return $company->supervisors()->orderBy('full_name')->get()
            ->mapWithKeys(fn (CompanySupervisor $supervisor): array => [$supervisor->company_sv_id => $supervisor->full_name])
            ->all();
    }

    /**
     * Row shape used by the applications table (dashboard + list).
     *
     * @return array<string, mixed>
     */
    protected function applicationRow(Application $application): array
    {
        $student = $application->student;

        return [
            'id' => $application->application_id,
            'initials' => $student->user?->initials() ?? '—',
            'name' => $student->full_name,
            'matric_no' => $student->matric_no,
            'programme' => $student->programme,
            'cgpa' => number_format((float) $student->cgpa, 2),
            'position' => $application->position->position_title,
            'applied' => $application->applied_date->format('d M'),
            'status' => $application->application_status->label(),
        ];
    }
}
