<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use App\Enums\VisitMode;
use App\Enums\VisitStatus;
use Database\Factories\SupervisorVisitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Faculty supervisor visit to an intern (ERD: SUPERVISOR_VISIT).
 */
#[Fillable(['placement_id', 'lecturer_id', 'visit_date', 'visit_mode', 'visit_status', 'meeting_link', 'visit_notes', 'distance_km', 'company_response', 'proposed_visit_date', 'company_response_reason', 'company_responded_at', 'lecturer_confirmed_at'])]
class SupervisorVisit extends Model
{
    /** @use HasFactory<SupervisorVisitFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'SUPERVISOR_VISIT';

    protected $primaryKey = 'visit_id';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_date' => 'datetime',
            'visit_mode' => VisitMode::class,
            'visit_status' => VisitStatus::class,
            'distance_km' => 'decimal:1',
            'proposed_visit_date' => 'datetime',
            'company_responded_at' => 'datetime',
            'lecturer_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Placement, $this>
     */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class, 'placement_id', 'placement_id');
    }

    /**
     * @return BelongsTo<FacultySupervisor, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(FacultySupervisor::class, 'lecturer_id', 'lecturer_id');
    }

    /**
     * @return HasOne<ExpenseClaim, $this>
     */
    public function claim(): HasOne
    {
        return $this->hasOne(ExpenseClaim::class, 'visit_id', 'visit_id');
    }

    /**
     * Completed physical visits whose claim has not been submitted yet
     * (no claim, or only a draft).
     *
     * @param  Builder<SupervisorVisit>  $query
     */
    #[Scope]
    protected function claimable(Builder $query): void
    {
        $query->where('visit_mode', VisitMode::Physical)
            ->where('visit_status', VisitStatus::Completed)
            ->whereDoesntHave('claim', fn (Builder $claims) => $claims->where('claim_status', '!=', ClaimStatus::Draft));
    }

    /**
     * Whether a claim can still be submitted for this visit.
     */
    public function isClaimable(): bool
    {
        return $this->visit_mode === VisitMode::Physical
            && $this->visit_status === VisitStatus::Completed
            && ($this->claim === null || $this->claim->claim_status === ClaimStatus::Draft);
    }
}
