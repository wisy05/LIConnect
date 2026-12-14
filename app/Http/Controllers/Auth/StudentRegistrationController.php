<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterStudentRequest;
use App\Models\Student;
use App\Models\User;
use App\Support\Lookups;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class StudentRegistrationController extends Controller
{
    /**
     * AUTH-02 · Register – Student.
     */
    public function create(): View
    {
        return view('auth.register', [
            'programmes' => Lookups::programmesByFaculty(),
        ]);
    }

    /**
     * Create the login account (USER_ACCOUNT) and the student profile
     * (STUDENT) together.
     */
    public function store(RegisterStudentRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                'email' => strtolower($request->validated('email')),
                'password_hash' => $request->validated('password'),
                'role' => UserRole::Student,
                'account_status' => AccountStatus::Active,
            ]);

            Student::create([
                'user_id' => $user->user_id,
                'matric_no' => strtoupper($request->validated('matric_no')),
                'full_name' => $request->validated('name'),
                'programme' => $request->validated('programme'),
            ]);

            return $user;
        });

        event(new Registered($user));

        return redirect()->route('login')->with('status', 'Account created. Please log in with your UTeM email.');
    }
}
