<?php

namespace App\Http\Controllers\Company;

use App\Enums\PlacementStatus;
use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\UpdateCompanyProfileRequest;
use App\Models\CompanyBranch;
use App\Models\CompanySupervisor;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use ResolvesCompany;

    /**
     * COM-02 · Company Profile.
     */
    public function edit(Request $request): View
    {
        $company = $this->company($request);

        return view('company.profile.edit', [
            'company' => [
                'name' => $company->company_name,
                'ssm_no' => $company->ssm_no,
                'industry' => $company->industry,
                'address' => $company->address,
                'email' => $company->contact_email,
                'phone' => $company->contact_no,
                'about' => $company->description,
                'status' => $company->approval_status === 'approved' ? 'Verified' : ucfirst((string) $company->approval_status),
            ],
            'branches' => $company->branches()->orderByDesc('is_hq')->orderBy('branch_name')->get()
                ->map(fn (CompanyBranch $branch): array => [
                    'icon' => $branch->is_hq ? 'building' : 'map-pin',
                    'name' => $branch->branch_name.($branch->is_hq ? ' (HQ)' : ''),
                    'address' => $branch->address,
                    'status' => $branch->is_hq ? 'HQ' : ucfirst((string) $branch->branch_status),
                ])->all(),
            'supervisors' => $company->supervisors()->with('user')
                ->withCount(['placements' => fn ($query) => $query->where('placement_status', PlacementStatus::Active)])
                ->orderBy('full_name')->get()
                ->map(fn (CompanySupervisor $supervisor): array => [
                    'initials' => $supervisor->user->initials(),
                    'name' => $supervisor->full_name,
                    'role' => $supervisor->job_title.' · '.trans_choice(':count intern|:count interns', $supervisor->placements_count),
                ])->all(),
            'industries' => Lookups::industries(),
        ]);
    }

    public function update(UpdateCompanyProfileRequest $request): RedirectResponse
    {
        $company = $this->company($request);

        $company->fill([
            'company_name' => $request->validated('name'),
            'ssm_no' => $request->validated('ssm_no'),
            'industry' => $request->validated('industry'),
            'address' => $request->validated('address'),
            'contact_email' => $request->validated('email'),
            'contact_no' => $request->validated('phone'),
            'description' => $request->validated('about'),
        ]);

        if ($request->hasFile('logo')) {
            $company->logo_path = $request->file('logo')->store("companies/{$company->company_id}");
        }

        $company->save();

        return back()->with('status', 'Company profile updated.');
    }
}
