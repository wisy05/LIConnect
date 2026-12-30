<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Student application to an internship position (ERD: APPLICATION).
 */
#[Fillable(['student_id', 'position_id', 'document_id', 'letter_id', 'application_status', 'company_feedback', 'message_to_company', 'interview_date', 'interview_location'])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'APPLICATION';

    protected $primaryKey = 'application_id';

    public const CREATED_AT = 'applied_date';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'application_status' => ApplicationStatus::class,
            'applied_date' => 'datetime',
            'interview_date' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    /**
     * @return BelongsTo<InternshipPosition, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(InternshipPosition::class, 'position_id', 'position_id');
    }

    /**
     * @return BelongsTo<StudentDocument, $this>
     */
    public function resume(): BelongsTo
    {
        return $this->belongsTo(StudentDocument::class, 'document_id', 'document_id');
    }

    /**
     * @return BelongsTo<StudentDocument, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(StudentDocument::class, 'letter_id', 'document_id');
    }

    /**
     * @return HasOne<Placement, $this>
     */
    public function placement(): HasOne
    {
        return $this->hasOne(Placement::class, 'application_id', 'application_id');
    }
}
