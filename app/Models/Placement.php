<?php

namespace App\Models;

use App\Enums\PlacementStatus;
use Carbon\CarbonInterface;
use Database\Factories\PlacementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Confirmed internship placement (ERD: PLACEMENT).
 */
#[Fillable(['student_id', 'company_id', 'branch_id', 'application_id', 'company_sv_id', 'lecturer_id', 'start_date', 'end_date', 'placement_status'])]
class Placement extends Model
{
    /** @use HasFactory<PlacementFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'PLACEMENT';

    protected $primaryKey = 'placement_id';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }


/**
 * Normalise placement status before returning the enum.
 */
protected function placementStatus(): Attribute
{
    return Attribute::make(
        get: fn ($value) => PlacementStatus::from(
            match (strtolower(trim($value ?? ''))) {
                'complete', 'completed' => 'completed',
                'ongoing', 'active' => 'active',
                'pending' => 'pending',
                'rejected' => 'rejected',
                default => strtolower(trim($value ?? '')),
            }
        ),
    );
}

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'company_id');
    }

    /**
     * @return BelongsTo<CompanyBranch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(CompanyBranch::class, 'branch_id', 'branch_id');
    }

    /**
     * State of the placement location (the branch's state), used to group
     * students for faculty supervisors.
     */
    public function state(): ?string
    {
        return $this->branch?->state;
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class, 'application_id', 'application_id');
    }

    /**
     * @return BelongsTo<CompanySupervisor, $this>
     */
    public function companySupervisor(): BelongsTo
    {
        return $this->belongsTo(CompanySupervisor::class, 'company_sv_id', 'company_sv_id');
    }

    /**
     * @return BelongsTo<FacultySupervisor, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(FacultySupervisor::class, 'lecturer_id', 'lecturer_id');
    }

    /**
     * @return HasMany<LogbookEntry, $this>
     */
    public function logbookEntries(): HasMany
    {
        return $this->hasMany(LogbookEntry::class, 'placement_id', 'placement_id');
    }

    /**
     * @return HasMany<ProgressReport, $this>
     */
    public function progressReports(): HasMany
    {
        return $this->hasMany(ProgressReport::class, 'placement_id', 'placement_id');
    }

    /**
     * @return HasMany<PerformanceEvaluation, $this>
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(PerformanceEvaluation::class, 'placement_id', 'placement_id');
    }

    /**
     * @return HasMany<PlacementChangeRequest, $this>
     */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(PlacementChangeRequest::class, 'placement_id', 'placement_id');
    }

    /**
     * @return HasMany<SupervisorVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(SupervisorVisit::class, 'placement_id', 'placement_id');
    }

    /**
     * Total internship length in weeks (rounded up).
     */
    public function totalWeeks(): int
    {
        return max(1, (int) ceil($this->start_date->diffInDays($this->end_date) / 7));
    }

    /**
     * Current internship week, clamped to 0…totalWeeks.
     */
    public function currentWeek(?CarbonInterface $today = null): int
    {
        $today ??= today();

        if ($today->lt($this->start_date)) {
            return 0;
        }

        return min($this->totalWeeks(), (int) floor($this->start_date->diffInDays($today) / 7) + 1);
    }

    /**
     * The four progress report slots (three 4-week reports + final report).
     *
     * @return list<array{number: int, title: string, period: string, opens: CarbonInterface, due: CarbonInterface}>
     */
    public function reportSchedule(): array
    {
        $slots = [[1, 4], [5, 8], [9, 12], [13, $this->totalWeeks()]];
        $schedule = [];

        foreach ($slots as $index => [$firstWeek, $lastWeek]) {
            $isFinal = $index === array_key_last($slots);

            $schedule[] = [
                'number' => $index + 1,
                'title' => 'Progress Report '.($index + 1),
                'period' => "Week {$firstWeek} – {$lastWeek}".($isFinal ? ' (Final)' : ''),
                'opens' => $this->start_date->copy()->addWeeks($firstWeek - 1),
                'due' => $isFinal ? $this->end_date->copy() : $this->start_date->copy()->addWeeks($lastWeek + 3),
            ];
        }

        return $schedule;
    }

    /**
     * Placements of one faculty's students (every faculty when $faculty is null).
     *
     * @param  Builder<Placement>  $query
     */
    #[Scope]
    protected function inFaculty(Builder $query, ?string $faculty): void
    {
        $query->when($faculty, fn (Builder $query, string $faculty) => $query->whereHas('student', fn (Builder $student) => $student->where('faculty', $faculty)));
    }
}
