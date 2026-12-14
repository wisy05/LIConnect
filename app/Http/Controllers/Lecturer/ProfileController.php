<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lecturer\Concerns\ResolvesLecturer;
use App\Http\Requests\Lecturer\UpdateLecturerProfileRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use ResolvesLecturer;

    /**
     * My Profile & Password (no dedicated Figma frame; mirrors the other portals).
     */
    public function edit(Request $request): View
    {
        $lecturer = $this->lecturer($request);
        $user = $request->user();

        return view('lecturer.profile.edit', ['lecturer' => [
            'name' => $lecturer->full_name,
            'display_name' => $lecturer->full_name,
            'initials' => $user->initials(),
            'staff_no' => '—',
            'faculty' => $lecturer->faculty ? $lecturer->faculty.', UTeM' : '—',
            'department' => $lecturer->faculty ? Lookups::facultyName($lecturer->faculty) : 'Faculty supervisor',
            'phone' => $lecturer->phone_no,
            'office' => $lecturer->office,
            'preferred_state' => $lecturer->preferred_state,
            'assigned_state' => $lecturer->assigned_state,
            'email' => $user->email,
            'last_login' => 'Member since '.$user->created_at->format('d M Y'),
        ], 'states' => Lookups::states()]);
    }

    public function update(UpdateLecturerProfileRequest $request): RedirectResponse
    {
        $this->lecturer($request)->update([
            'full_name' => $request->validated('name'),
            'phone_no' => $request->validated('phone'),
            'office' => $request->validated('office'),
            'preferred_state' => $request->validated('preferred_state'),
        ]);

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password_hash' => $request->validated('password')]);

        return back()->with('status', 'Password updated.');
    }
}
