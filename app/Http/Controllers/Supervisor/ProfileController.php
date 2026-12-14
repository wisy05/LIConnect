<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Supervisor\Concerns\ResolvesSupervisor;
use App\Http\Requests\Supervisor\UpdateSupervisorProfileRequest;
use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use ResolvesSupervisor;

    /**
     * CSV-02 · My Profile & Password.
     */
    public function edit(Request $request): View
    {
        $supervisor = $this->supervisor($request);
        $user = $request->user();

        return view('supervisor.profile.edit', ['supervisor' => [
            'name' => $supervisor->full_name,
            'display_name' => $supervisor->full_name,
            'initials' => $user->initials(),
            'job_title' => $supervisor->job_title,
            'phone' => $supervisor->phone_no,
            'email' => $user->email,
            'company' => $supervisor->company->company_name,
            'branch' => $supervisor->company->headquarters?->branch_name ?? '—',
            'last_login' => 'Member since '.$user->created_at->format('d M Y'),
        ]]);
    }

    public function update(UpdateSupervisorProfileRequest $request): RedirectResponse
    {
        $this->supervisor($request)->update([
            'full_name' => $request->validated('name'),
            'phone_no' => $request->validated('phone'),
            'job_title' => $request->validated('job_title'),
        ]);

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password_hash' => $request->validated('password')]);

        return back()->with('status', 'Password updated.');
    }
}
