<?php

namespace App\Models;

use App\Models\Concerns\UsesCompanySupervisorDatabase;
use Database\Factories\CompanySupervisorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Company staff supervising interns (ERD: COMPANY_SUPERVISOR).
 */
#[Fillable(['user_id', 'company_id', 'full_name', 'job_title', 'phone_no'])]
class CompanySupervisor extends Model
{
    /** @use HasFactory<CompanySupervisorFactory> */
    use HasFactory, UsesCompanySupervisorDatabase;

    protected $connection = 'pgsql';
    protected $table = 'COMPANY_SUPERVISOR';

    protected $primaryKey = 'company_sv_id';

    public $timestamps = false;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'company_id');
    }

    /**
     * @return HasMany<Placement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class, 'company_sv_id', 'company_sv_id');
    }

    /**
     * @return HasMany<PerformanceEvaluation, $this>
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(PerformanceEvaluation::class, 'company_sv_id', 'company_sv_id');
    }
}
