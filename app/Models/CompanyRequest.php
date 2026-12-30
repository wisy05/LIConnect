<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Database\Factories\CompanyRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Student request to add a company that is not yet registered (ERD: COMPANY_REQUEST).
 */
#[Fillable(['student_id', 'company_id', 'user_id', 'company_name', 'ssm_no', 'industry', 'address', 'contact_person', 'contact_email', 'contact_no', 'reason', 'supporting_doc_path', 'request_status', 'admin_remarks', 'decided_at'])]
class CompanyRequest extends Model
{
    /** @use HasFactory<CompanyRequestFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'COMPANY_REQUEST';

    protected $primaryKey = 'company_request_id';

    public const CREATED_AT = 'requested_at';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_status' => RequestStatus::class,
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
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
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'company_id');
    }

    /**
     * The LI administrator who decided the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * Requests from one faculty's students (every faculty when $faculty is null).
     *
     * @param  Builder<CompanyRequest>  $query
     */
    #[Scope]
    protected function inFaculty(Builder $query, ?string $faculty): void
    {
        $query->when($faculty, fn (Builder $query, string $faculty) => $query->whereHas('student', fn (Builder $student) => $student->where('faculty', $faculty)));
    }
}
