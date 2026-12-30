<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use Database\Factories\ExpenseClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lecturer travel claim for one physical visit (ERD: EXPENSE_CLAIM).
 */
#[Fillable(['visit_id', 'claim_amount', 'claim_status', 'expected_payment_date', 'payment_date', 'admin_remarks', 'payment_reference', 'lecturer_remarks', 'decided_at'])]
class ExpenseClaim extends Model
{
    /** @use HasFactory<ExpenseClaimFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'EXPENSE_CLAIM';

    protected $primaryKey = 'claim_id';

    public const CREATED_AT = 'submitted_date';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'claim_amount' => 'decimal:2',
            'submitted_date' => 'datetime',
            'claim_status' => ClaimStatus::class,
            'expected_payment_date' => 'date',
            'payment_date' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SupervisorVisit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(SupervisorVisit::class, 'visit_id', 'visit_id');
    }

    /**
     * @return HasMany<ClaimItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ClaimItem::class, 'claim_id', 'claim_id');
    }

    /**
     * Human reference shown in the UI, e.g. CLM-031.
     */
    public function reference(): string
    {
        return sprintf('CLM-%03d', $this->claim_id);
    }

    /**
     * Claims of one faculty's lecturers (every faculty when $faculty is null).
     *
     * @param  Builder<ExpenseClaim>  $query
     */
    #[Scope]
    protected function inFaculty(Builder $query, ?string $faculty): void
    {
        $query->when($faculty, fn (Builder $query, string $faculty) => $query->whereHas('visit.lecturer', fn (Builder $lecturer) => $lecturer->where('faculty', $faculty)));
    }
}
