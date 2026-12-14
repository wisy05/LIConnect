<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Http\Requests\Student\UpdateProfileRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use ResolvesStudent;

    /**
     * STU-02 · My Profile.
     */
    public function edit(Request $request): View
    {
        $student = $this->student($request);
        $user = $request->user();

        return view('student.profile.edit', [
            'student' => [
                'name' => $student->full_name,
                'display_name' => $student->full_name,
                'initials' => $user->initials(),
                'matric_no' => $student->matric_no,
                'email' => $user->email,
                'phone' => $student->phone_no,
                'programme' => $student->programme,
                'faculty' => $student->faculty ? $student->faculty.' – '.Lookups::facultyName($student->faculty) : '—',
                'cgpa' => $student->cgpa,
                'session' => $student->session,
                'created_at' => $user->created_at?->format('d M Y'),
            ],
            'options' => [
                'programmes' => Lookups::programmesByFaculty(),
                'sessions' => Lookups::SESSIONS,
            ],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->student($request)->update([
            'full_name' => $request->validated('name'),
            'phone_no' => $request->validated('phone'),
            'programme' => $request->validated('programme'),
            'cgpa' => $request->validated('cgpa'),
            'session' => $request->validated('session'),
        ]);

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password_hash' => $request->validated('password')]);

        return back()->with('status', 'Password updated.');
    }
}
