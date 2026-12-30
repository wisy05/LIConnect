<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Database\Factories\ProgressReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Progress report reviewed by the faculty supervisor (ERD: PROGRESS_REPORT).
 */
#[Fillable(['placement_id', 'report_title', 'file_path', 'student_notes', 'submitted_date', 'report_status', 'lecturer_feedback', 'reviewed_at'])]
class ProgressReport extends Model
{
    /** @use HasFactory<ProgressReportFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'PROGRESS_REPORT';

    protected $primaryKey = 'report_id';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_date' => 'datetime',
            'report_status' => ReportStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Placement, $this>
     */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class, 'placement_id', 'placement_id');
    }
}
