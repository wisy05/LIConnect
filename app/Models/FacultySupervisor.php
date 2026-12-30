<?php

namespace App\Models;

use App\Enums\PlacementStatus;
use Database\Factories\FacultySupervisorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lecturer acting as faculty supervisor (ERD: FACULTY_SUPERVISOR).
 *
 * preferred_state, preferred_state_2 and preferred_state_3 are the lecturer's
 * first, second and third choice of state; assigned_state is the state
 * (zone) the LI admin gave the lecturer for supervision.
 */
#[Fillable(['user_id', 'full_name', 'faculty', 'phone_no', 'office', 'preferred_state', 'preferred_state_2', 'preferred_state_3', 'assigned_state'])]
class FacultySupervisor extends Model
{
    /** @use HasFactory<FacultySupervisorFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'FACULTY_SUPERVISOR';

    protected $primaryKey = 'lecturer_id';

    public $timestamps = false;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * @return HasMany<Placement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class, 'lecturer_id', 'lecturer_id');
    }

    /**
     * Pending and ongoing placements (the lecturer's current supervision load).
     *
     * @return HasMany<Placement, $this>
     */
    public function currentPlacements(): HasMany
    {
        return $this->placements()->whereIn('placement_status', [PlacementStatus::Pending, PlacementStatus::Active]);
    }

    /**
     * @return HasMany<SupervisorVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(SupervisorVisit::class, 'lecturer_id', 'lecturer_id');
    }

    /**
     * The lecturer's chosen states in order of preference (choice 1 first).
     *
     * @return list<string>
     */
    public function preferredStates(): array
    {
        return array_values(array_filter([$this->preferred_state, $this->preferred_state_2, $this->preferred_state_3]));
    }

    /**
     * Lecturers of one faculty (every faculty when $faculty is null).
     *
     * @param  Builder<FacultySupervisor>  $query
     */
    #[Scope]
    protected function inFaculty(Builder $query, ?string $faculty): void
    {
        $query->when($faculty, fn (Builder $query, string $faculty) => $query->where('faculty', $faculty));
    }
}
