<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\Relations\AccountCompany;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Login account (ERD table USER_ACCOUNT).
 *
 * @property int $user_id
 * @property string $email
 * @property UserRole $role
 * @property AccountStatus $account_status
 */
#[Fillable(['email', 'password_hash', 'role', 'account_status'])]
#[Hidden(['password_hash', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const UPDATED_AT = null;

    protected $table = 'USER_ACCOUNT';
    protected $connection = 'sqlsrv';
    protected $primaryKey = 'user_id';

    /**
     * Column holding the hashed password (used by Auth::attempt and rehashing).
     *
     * @var string
     */
    protected $authPasswordName = 'password_hash';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'role' => UserRole::class,
            'account_status' => AccountStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<Student, $this>
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'user_id', 'user_id');
    }

    /**
     * @return HasOne<FacultySupervisor, $this>
     */
    public function lecturer(): HasOne
    {
        return $this->hasOne(FacultySupervisor::class, 'user_id', 'user_id');
    }

    /**
     * The company this HR account manages.
     */
    public function company(): AccountCompany
    {
        $company = $this->newRelatedInstance(Company::class);

        return new AccountCompany($company->newQuery(), $this, $company->qualifyColumn('user_id'), 'user_id');
    }

    /**
     * @return HasOne<CompanySupervisor, $this>
     */
    public function companySupervisor(): HasOne
    {
        return $this->hasOne(CompanySupervisor::class, 'user_id', 'user_id');
    }

    /**
     * @return HasOne<Administrator, $this>
     */
    public function administrator(): HasOne
    {
        return $this->hasOne(Administrator::class, 'user_id', 'user_id');
    }

    /**
     * In-app notifications (ERD table NOTIFICATION).
     *
     * @return HasMany<UserNotification, $this>
     */
    public function appNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'user_id', 'user_id');
    }

    /**
     * The role-specific profile row (STUDENT, COMPANY, …) for this account.
     */
    public function profile(): ?Model
    {
        return match ($this->role) {
            UserRole::Student => $this->student,
            UserRole::FacultySupervisor => $this->lecturer,
            UserRole::Company => $this->company,
            UserRole::CompanySupervisor => $this->companySupervisor,
            UserRole::Admin => $this->administrator,
        };
    }

    public function displayName(): string
    {
        $profile = $this->profile();

        return $profile?->full_name ?? $profile?->company_name ?? $this->email;
    }

    public function initials(): string
    {
        return str($this->displayName())
            ->replaceMatches('/^(Dr|Ts|Pn|En|Prof)\.?\s+/i', '')
            ->explode(' ')
            ->filter()
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');
    }

    public function isActive(): bool
    {
        return $this->account_status === AccountStatus::Active;
    }

    /**
     * Faculty an LI admin manages (null = every faculty, or not an admin).
     */
    public function managedFaculty(): ?string
    {
        return $this->role === UserRole::Admin ? $this->administrator?->faculty : null;
    }

    /**
     * Whether an LI admin may manage records of the given faculty.
     */
    public function managesFaculty(?string $faculty): bool
    {
        $managed = $this->managedFaculty();

        return $managed === null || $managed === $faculty;
    }

    /**
     * Whether an LI admin may manage this account: company accounts are shared,
     * the rest belong to the faculty of their profile (same rule as inFaculty).
     */
    public function managesUser(User $user): bool
    {
        return in_array($user->role, [UserRole::Company, UserRole::CompanySupervisor], true)
            || $this->managesFaculty($user->profile()?->faculty);
    }

    /**
     * Accounts of one faculty's students, lecturers and admins; company accounts are shared by every faculty (every faculty when $faculty is null).
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function inFaculty(Builder $query, ?string $faculty): void
    {
        $query->when($faculty, fn (Builder $query, string $faculty) => $query->where(fn (Builder $query) => $query
            ->whereIn('role', [UserRole::Company, UserRole::CompanySupervisor])
            ->orWhereHas('student', fn (Builder $student) => $student->where('faculty', $faculty))
            ->orWhereHas('lecturer', fn (Builder $lecturer) => $lecturer->where('faculty', $faculty))
            ->orWhereHas('administrator', fn (Builder $admin) => $admin->where('faculty', $faculty))));
    }
}
