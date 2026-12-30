<?php

namespace App\Models;

use App\Models\Concerns\UsesCompanySupervisorDatabase;
use Database\Factories\EvaluationScoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Score for one criterion of a performance evaluation (ERD: EVALUATION_SCORE).
 */
#[Fillable(['evaluation_id', 'criteria_name', 'score'])]
class EvaluationScore extends Model
{
    /** @use HasFactory<EvaluationScoreFactory> */
    use HasFactory, UsesCompanySupervisorDatabase;


    protected $connection = 'pgsql';
    protected $table = 'EVALUATION_SCORE';

    protected $primaryKey = 'score_id';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<PerformanceEvaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(PerformanceEvaluation::class, 'evaluation_id', 'evaluation_id');
    }
}
