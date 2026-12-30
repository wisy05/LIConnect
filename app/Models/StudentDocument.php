<?php

namespace App\Models;

use Database\Factories\StudentDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Resume, application letter or other student document (ERD: STUDENT_DOCUMENT).
 */
#[Fillable(['student_id', 'document_type', 'file_name', 'file_path'])]
class StudentDocument extends Model
{
    /** @use HasFactory<StudentDocumentFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'STUDENT_DOCUMENT';

    protected $primaryKey = 'document_id';

    public const CREATED_AT = 'uploaded_at';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }
}
