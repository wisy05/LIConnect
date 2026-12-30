<?php

namespace App\Models;

use App\Enums\PlacementStatus;
use App\Support\Lookups;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Student profile (ERD: STUDENT).
 */
#[Fillable(['user_id', 'matric_no', 'full_name', 'programme', 'faculty', 'phone_no', 'cgpa', 'session'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'STUDENT';

    protected $primaryKey = 'student_id';

    public $timestamps = false;

    /**
     * Setting the programme also sets its faculty (e.g. BAXI → FAIX), so the
     * faculty is never chosen separately and cannot drift out of sync. A
     * mutator (not a model event) so it also applies while seeding.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function programme(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): array => [
                'programme' => $value,
                'faculty' => Lookups::facultyOf($value) ?? $this->attributes['faculty'] ?? null,
            ],
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cgpa' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * @return HasMany<StudentDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class, 'student_id', 'student_id');
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'student_id', 'student_id');
    }

    /**
     * @return HasMany<Placement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class, 'student_id', 'student_id');
    }

    /**
     * @return HasMany<CompanyRequest, $this>
     */
    public function companyRequests(): HasMany
    {
        return $this->hasMany(CompanyRequest::class, 'student_id', 'student_id');
    }

    /**
     * The student's live placement (awaiting admin approval or ongoing).
     *
     * @return HasOne<Placement, $this>
     */
    public function currentPlacement(): HasOne
    {
        return $this->hasOne(Placement::class, 'student_id', 'student_id')->ofMany(
            ['placement_id' => 'max'],
            fn (Builder $query) => $query->whereIn('placement_status', [PlacementStatus::Pending, PlacementStatus::Active]),
        );
    }

    /**
     * Name used in greetings, without common Malay name prefixes
     * ("Muhammad Haziq Darwisy" → "Haziq").
     */
    public function preferredName(): string
    {
        $name = (string) preg_replace('/^(Muhammad|Muhamad|Mohd|Mohamad|Mohammad|Nur|Nurul|Siti|Ahmad)\s+/i', '', trim($this->full_name));

        return explode(' ', $name)[0] ?: $this->full_name;
    }

    /**
     * Students of one faculty (every faculty when $faculty is null).
     *
     * @param  Builder<Student>  $query
     */
    #[Scope]
    protected function inFaculty(Builder $query, ?string $faculty): void
    {
        $query->when($faculty, fn (Builder $query, string $faculty) => $query->where('faculty', $faculty));
    }
}
