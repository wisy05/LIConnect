<?php

namespace App\Models;

use App\Enums\EvaluationStatus;
use App\Models\Concerns\UsesCompanySupervisorDatabase;
use Database\Factories\PerformanceEvaluationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Company supervisor evaluation of an intern (ERD: PERFORMANCE_EVALUATION).
 */
#[Fillable(['placement_id', 'company_sv_id', 'performance_score', 'strengths', 'improvements', 'comments', 'job_offer', 'evaluation_status'])]
class PerformanceEvaluation extends Model
{
    /** @use HasFactory<PerformanceEvaluationFactory> */
    use HasFactory, UsesCompanySupervisorDatabase;

    protected $connection = 'pgsql';
    protected $table = 'PERFORMANCE_EVALUATION';

    protected $primaryKey = 'evaluation_id';

    public const CREATED_AT = 'submitted_date';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'performance_score' => 'decimal:2',
            'submitted_date' => 'datetime',
            'evaluation_status' => EvaluationStatus::class,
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
     * @return BelongsTo<CompanySupervisor, $this>
     */
    public function companySupervisor(): BelongsTo
    {
        return $this->belongsTo(CompanySupervisor::class, 'company_sv_id', 'company_sv_id');
    }

    /**
     * @return HasMany<EvaluationScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(EvaluationScore::class, 'evaluation_id', 'evaluation_id');
    }
}
