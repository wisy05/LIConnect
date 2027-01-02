<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportUsersRequest;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\Company;
use App\Models\CompanySupervisor;
use App\Models\User;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Role names used in the console (badges, tabs, filters).
     *
     * @var array<string, string>
     */
    public const ROLE_LABELS = [
        'student' => 'Student',
        'faculty_supervisor' => 'Faculty Supervisor',
        'company' => 'Company',
        'company_supervisor' => 'Company Supervisor',
        'admin' => 'Admin',
    ];

    /**
     * Roles the admin can create here. Company accounts are created through
     * "Add Company"; company supervisors are added by the company HR.
     *
     * @var list<string>
     */
    public const CREATABLE_ROLES = ['student', 'faculty_supervisor', 'admin'];

    /**
     * How many CSV row errors are listed before "… and N more".
     */
    private const IMPORT_ERRORS_SHOWN = 5;

    /**
     * ADM-02 · User Accounts.
     */
    public function index(Request $request): View
    {
        $role = UserRole::tryFrom((string) $request->query('role'));
        $status = AccountStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('q'));

        $faculty = $request->user()->managedFaculty();

        $users = User::query()
            ->inFaculty($faculty)
            ->with(['student', 'lecturer', 'company', 'companySupervisor.company', 'administrator'])
            ->when($role, fn (Builder $query) => $query->where('role', $role))
            ->when($status, fn (Builder $query) => $query->where('account_status', $status))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('email', 'like', "%{$search}%")
                ->orWhereHas('student', fn (Builder $student) => $student->where('full_name', 'like', "%{$search}%")->orWhere('matric_no', 'like', "%{$search}%"))
                ->orWhereHas('lecturer', fn (Builder $lecturer) => $lecturer->where('full_name', 'like', "%{$search}%"))
                ->orWhereIn('user_id', Company::query()->where('company_name', 'like', "%{$search}%")->get()->pluck('user_id')->filter())
                ->orWhereIn('user_id', CompanySupervisor::query()->where('full_name', 'like', "%{$search}%")->pluck('user_id'))
                ->orWhereHas('administrator', fn (Builder $admin) => $admin->where('full_name', 'like', "%{$search}%"))))
            ->orderByDesc('user_id')
            ->get();

        $counts = User::query()->inFaculty($faculty)->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');

        return view('admin.users.index', [
            'users' => $users->map(fn (User $user): array => $this->row($user))->all(),
            'roles' => self::ROLE_LABELS,
            'tabs' => ['all' => 'All ('.number_format($counts->sum()).')'] + collect(self::ROLE_LABELS)
                ->mapWithKeys(fn (string $label, string $value): array => [$value => str($label)->plural().' ('.number_format((int) ($counts[$value] ?? 0)).')'])
                ->all(),
            'statuses' => AccountStatus::options(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.users.form', [
            'user' => null,
            'roles' => array_intersect_key(self::ROLE_LABELS, array_flip(self::CREATABLE_ROLES)),
            'statuses' => [AccountStatus::Active->value => 'Active', AccountStatus::Suspended->value => 'Suspended'],
        ] + self::facultyField($request->user()));
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $user = DB::transaction(fn (): User => $this->createAccount(
            $request->validated('name'),
            $request->validated('email'),
            UserRole::from($request->validated('role')),
            $request->validated('identifier'),
            AccountStatus::from($request->validated('status')),
            $request->user()->managedFaculty() ?? $request->validated('faculty'),
        ));

        if ($user->isActive()) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return redirect()->route('admin.users.index')->with('status', $user->isActive()
            ? 'User account created and a link to set the password was emailed.'
            : 'User account created (suspended).');
    }

    public function edit(Request $request, User $user): View
    {
        abort_unless($request->user()->managesUser($user), 404);

        return view('admin.users.form', [
            'user' => $this->row($user),
            'roles' => self::ROLE_LABELS,
            'statuses' => [AccountStatus::Active->value => 'Active', AccountStatus::Suspended->value => 'Suspended']
                + ($user->account_status === AccountStatus::Invited ? [AccountStatus::Invited->value => 'Invited'] : []),
        ] + self::facultyField($request->user()));
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->managesUser($user), 404);

        if ($user->is($request->user()) && $request->validated('status') !== AccountStatus::Active->value) {
            return back()->withInput()->withErrors(['status' => 'You cannot suspend your own account.']);
        }

        DB::transaction(function () use ($request, $user): void {
            $user->update([
                'email' => $request->validated('email'),
                'account_status' => AccountStatus::from($request->validated('status')),
            ]);

            $profile = $user->profile();
            $faculty = $request->user()->managedFaculty() ?? $request->validated('faculty');

            match ($user->role) {
                UserRole::Company => $profile?->update(['company_name' => $request->validated('name')]),
                UserRole::Student => $profile?->update(['full_name' => $request->validated('name'), 'matric_no' => $request->validated('identifier'), 'faculty' => $faculty]),
                UserRole::FacultySupervisor, UserRole::Admin => $profile?->update(['full_name' => $request->validated('name'), 'faculty' => $faculty]),
                default => $profile?->update(['full_name' => $request->validated('name')]),
            };
        });

        return redirect()->route('admin.users.index')->with('status', 'User account updated.');
    }

    /**
     * Import accounts from a CSV (name, email, role, matric no. for students /
     * faculty code for lecturers).
     * Every row is validated first; nothing is saved if any row is invalid.
     */
    public function import(ImportUsersRequest $request): RedirectResponse
    {
        $managedFaculty = $request->user()->managedFaculty();
        $rows = $this->readCsv($request->file('file')->getRealPath());
        $errors = [];
        $seenEmails = [];
        $seenMatrics = [];

        foreach ($rows as $line => $row) {
            $validator = Validator::make($row, [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:150', Rule::unique(User::class, 'email'), Rule::notIn($seenEmails)],
                'role' => ['required', Rule::in(self::CREATABLE_ROLES)],
                'identifier' => ['nullable', 'required_if:role,student', 'string', 'max:20', Rule::unique('STUDENT', 'matric_no'), Rule::notIn($seenMatrics)],
                'faculty' => ['nullable', 'required_if:role,faculty_supervisor', Rule::in($managedFaculty ? [$managedFaculty] : array_keys(Lookups::FACULTIES))],
            ], [
                'email.not_in' => 'The email appears twice in the file.',
                'identifier.not_in' => 'The matric no. appears twice in the file.',
                'identifier.required_if' => 'The matric no. is required for students.',
                'role.in' => 'The role must be student, lecturer or admin.',
                'faculty.required_if' => 'The faculty code (e.g. FTKM) is required for lecturers.',
                'faculty.in' => $managedFaculty
                    ? "You can only import lecturers of {$managedFaculty}."
                    : 'The faculty code must be one of '.implode(', ', array_keys(Lookups::FACULTIES)).'.',
            ]);

            if ($validator->fails()) {
                $errors[] = "Row {$line}: ".$validator->errors()->first();
            }

            $seenEmails[] = mb_strtolower((string) $row['email']);
            if ($row['identifier'] !== null) {
                $seenMatrics[] = $row['identifier'];
            }
        }

        if ($rows === []) {
            $errors[] = 'The file has no user rows.';
        }

        if ($errors !== []) {
            $shown = array_slice($errors, 0, self::IMPORT_ERRORS_SHOWN);
            $more = count($errors) - count($shown);

            return redirect()->to(route('admin.users.index').'#import-users')->withErrors([
                'file' => 'Nothing was imported. '.implode(' ', $shown).($more > 0 ? " … and {$more} more." : ''),
            ]);
        }

        $users = DB::transaction(fn (): array => array_map(fn (array $row): User => $this->createAccount(
            $row['name'],
            $row['email'],
            UserRole::from($row['role']),
            $row['identifier'],
            faculty: $managedFaculty ?? $row['faculty'],
        ), $rows));

        foreach ($users as $user) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return redirect()->route('admin.users.index')->with('status', trans_choice(
            ':count account imported. Each user was emailed a link to set their password.|:count accounts imported. Each user was emailed a link to set their password.',
            count($users),
        ));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->managesUser($user), 404);

        $status = Password::sendResetLink(['email' => $user->email]);

        return back()->with('status', $status === Password::RESET_LINK_SENT
            ? 'Password reset link sent to '.$user->email.'.'
            : __($status));
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->managesUser($user), 404);

        $user->update(['account_status' => AccountStatus::Active]);

        return back()->with('status', 'Account activated for '.$user->displayName().'.');
    }

    /**
     * USER_ACCOUNT plus the role's profile row. The random password is
     * replaced when the user follows the emailed link.
     */
    private function createAccount(string $name, string $email, UserRole $role, ?string $identifier, AccountStatus $status = AccountStatus::Active, ?string $faculty = null): User
    {
        $user = User::create([
            'email' => mb_strtolower($email),
            'password_hash' => Str::password(32),
            'role' => $role,
            'account_status' => $status,
        ]);

        match ($role) {
            UserRole::Student => $user->student()->create(['matric_no' => mb_strtoupper((string) $identifier), 'full_name' => $name, 'faculty' => $faculty]),
            UserRole::FacultySupervisor => $user->lecturer()->create(['full_name' => $name, 'faculty' => $faculty]),
            UserRole::Admin => $user->administrator()->create(['full_name' => $name, 'faculty' => $faculty]),
            default => null,
        };

        return $user;
    }

    /**
     * @return array<int, array{name: string|null, email: string|null, role: string|null, identifier: string|null, faculty: string|null}> keyed by CSV line number
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        $rows = [];
        $line = 0;

        while (($cells = fgetcsv($handle, escape: '')) !== false) {
            $line++;
            $cells = array_map(fn (?string $cell): ?string => ($cell = trim((string) $cell)) === '' ? null : $cell, $cells);

            if ($cells === [null] || ($line === 1 && mb_strtolower((string) $cells[0]) === 'name')) {
                continue;
            }

            $role = mb_strtolower((string) ($cells[2] ?? ''));
            $isLecturer = in_array($role, ['lecturer', 'faculty supervisor', 'faculty_supervisor'], true);

            $rows[$line] = [
                'name' => $cells[0] ?? null,
                'email' => isset($cells[1]) ? mb_strtolower($cells[1]) : null,
                'role' => $isLecturer ? 'faculty_supervisor' : ($role === '' ? null : $role),
                'identifier' => $isLecturer ? null : ($cells[3] ?? null),
                'faculty' => $isLecturer && isset($cells[3]) ? mb_strtoupper($cells[3]) : null,
            ];
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(User $user): array
    {
        $profile = $user->profile();

        return [
            'id' => $user->user_id,
            'initials' => $user->initials(),
            'name' => $user->displayName(),
            'meta' => match ($user->role) {
                UserRole::Student => $profile?->matric_no ?? '—',
                UserRole::FacultySupervisor => 'Lecturer · '.($profile?->faculty ?? 'FTMK'),
                UserRole::Company => 'Company',
                UserRole::CompanySupervisor => $profile?->company?->shortName() ?? 'Company supervisor',
                UserRole::Admin => 'LI Administrator',
            },
            'identifier' => $user->role === UserRole::Student ? $profile?->matric_no : null,
            'faculty' => in_array($user->role, [UserRole::Student, UserRole::FacultySupervisor, UserRole::Admin], true) ? $profile?->faculty : null,
            'role' => $user->role->value,
            'email' => $user->email,
            'created' => $user->created_at?->format('d M Y') ?? '—',
            'status' => $user->account_status->label(),
            'status_value' => $user->account_status->value,
        ];
    }

    /**
     * Faculty select of the user form. An admin of one faculty can only use
     * that faculty; an admin of every faculty may also leave it empty for a new
     * admin who manages every faculty.
     *
     * @return array{faculties: array<string, string>, defaultFaculty: string|null, facultyHint: string}
     */
    private static function facultyField(User $admin): array
    {
        $managed = $admin->managedFaculty();
        $options = collect(Lookups::FACULTIES)
            ->when($managed, fn ($faculties) => $faculties->only([$managed]))
            ->mapWithKeys(fn (array $names, string $code): array => [$code => "{$code} – {$names[0]}"])
            ->all();

        return [
            'faculties' => $managed ? $options : ['' => 'All faculties (admins only)'] + $options,
            'defaultFaculty' => $managed,
            'facultyHint' => $managed
                ? "You manage {$managed} only, so new accounts belong to {$managed}."
                : 'Required for students and lecturers. Leave “All faculties” for an admin who manages every faculty.',
        ];
    }
}
