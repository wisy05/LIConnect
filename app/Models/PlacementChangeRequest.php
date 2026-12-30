<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Database\Factories\PlacementChangeRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Request to change company / branch during the internship (ERD: PLACEMENT_CHANGE_REQUEST).
 */
#[Fillable(['placement_id', 'new_branch_id', 'change_type', 'justification', 'supporting_document', 'effective_date', 'request_status', 'new_company_id', 'new_supervisor_name', 'report_date'])]
class PlacementChangeRequest extends Model
{
    /** @use HasFactory<PlacementChangeRequestFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'PLACEMENT_CHANGE_REQUEST';

    protected $primaryKey = 'request_id';

    public const CREATED_AT = 'request_date';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'report_date' => 'date',
            'request_date' => 'datetime',
            'request_status' => RequestStatus::class,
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
     * @return BelongsTo<CompanyBranch, $this>
     */
    public function newBranch(): BelongsTo
    {
        return $this->belongsTo(CompanyBranch::class, 'new_branch_id', 'branch_id');
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function newCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'new_company_id', 'company_id');
    }

    /**
     * @return HasMany<ChangeApproval, $this>
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(ChangeApproval::class, 'request_id', 'request_id');
    }

    /**
     * Human reference shown in the UI, e.g. PCR-2026-014.
     */
    public function reference(): string
    {
        return sprintf('PCR-%s-%03d', ($this->request_date ?? now())->format('Y'), $this->request_id);
    }

    /**
     * Change requests of one faculty's students (every faculty when $faculty is null).
     *
     * @param  Builder<PlacementChangeRequest>  $query
     */
    #[Scope]
    protected function inFaculty(Builder $query, ?string $faculty): void
    {
        $query->when($faculty, fn (Builder $query, string $faculty) => $query->whereHas('placement.student', fn (Builder $student) => $student->where('faculty', $faculty)));
    }
}
