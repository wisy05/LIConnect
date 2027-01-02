<?php

namespace App\Models;

use App\Enums\PositionStatus;
use App\Models\Concerns\UsesCompanyDatabase;
use Database\Factories\InternshipPositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Internship position offered by a company (ERD: INTERNSHIP_POSITION).
 */
#[Fillable(['company_id', 'branch_id', 'position_title', 'description', 'requirements', 'vacancies', 'allowance', 'application_deadline', 'position_status', 'start_date', 'end_date'])]
class InternshipPosition extends Model
{
    /** @use HasFactory<InternshipPositionFactory> */
    use HasFactory;

    use UsesCompanyDatabase;

    protected $table = 'INTERNSHIP_POSITION';

    protected $primaryKey = 'position_id';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allowance' => 'decimal:2',
            'application_deadline' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'position_status' => PositionStatus::class,
        ];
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
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'position_id', 'position_id');
    }

    /**
     * Open positions whose application deadline has not passed.
     *
     * @param  Builder<InternshipPosition>  $query
     */
    #[Scope]
    protected function acceptingApplications(Builder $query): void
    {
        $query->where('position_status', PositionStatus::Open)
            ->where(fn (Builder $query) => $query
                ->whereNull('application_deadline')
                ->orWhereDate('application_deadline', '>=', today()));
    }

    /**
     * Open positions whose deadline has passed (closed by `positions:close-expired`).
     *
     * @param  Builder<InternshipPosition>  $query
     */
    #[Scope]
    protected function expired(Builder $query): void
    {
        $query->where('position_status', PositionStatus::Open)->whereDate('application_deadline', '<', today());
    }

    /**
     * The status students and companies see: an open position past its
     * deadline is shown as closed even before the daily job updates it.
     */
    public function effectiveStatus(): PositionStatus
    {
        return $this->position_status === PositionStatus::Open && $this->application_deadline?->lt(today())
            ? PositionStatus::Closed
            : $this->position_status;
    }

    public function isAcceptingApplications(): bool
    {
        return $this->effectiveStatus() === PositionStatus::Open;
    }
}
