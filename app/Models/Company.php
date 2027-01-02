<?php

namespace App\Models;

use App\Models\Concerns\UsesCompanyDatabase;
use App\Support\CompanyDatabase;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Registered company (ERD: COMPANY). user_id is the HR login account.
 */
#[Fillable(['user_id', 'company_name', 'ssm_no', 'industry', 'address', 'contact_email', 'contact_no', 'website', 'description', 'approval_status', 'logo_path', 'certificate_path', 'hr_contact_name'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    use UsesCompanyDatabase;

    protected $table = 'COMPANY';

    protected $primaryKey = 'company_id';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::creating(function (Company $company): void {
            if (CompanyDatabase::isExternal()) {
                $company->user_id ??= null;
                CompanyDatabase::ensurePlaceholderAccount($company->getAttributes()['user_id']);
            }
        });
    }

    /**
     * USER_ACCOUNT.user_id of the HR account, translated from the stored value
     * when the Company module lives in a teammate's database.
     *
     * @return Attribute<int|null, int|null>
     */
    protected function userId(): Attribute
    {
        return Attribute::make(
            get: fn (int|string|null $value): ?int => CompanyDatabase::toUserId($value === null ? null : (int) $value),
            set: fn (int|string|null $value): ?int => CompanyDatabase::toStoredAccountId($value === null ? null : (int) $value),
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * @return HasMany<CompanyBranch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(CompanyBranch::class, 'company_id', 'company_id');
    }

    /**
     * @return HasMany<CompanySupervisor, $this>
     */
    public function supervisors(): HasMany
    {
        return $this->hasMany(CompanySupervisor::class, 'company_id', 'company_id');
    }

    /**
     * @return HasMany<InternshipPosition, $this>
     */
    public function positions(): HasMany
    {
        return $this->hasMany(InternshipPosition::class, 'company_id', 'company_id');
    }

    /**
     * @return HasMany<Placement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class, 'company_id', 'company_id');
    }

    /**
     * @return HasOne<CompanyBranch, $this>
     */
    public function headquarters(): HasOne
    {
        return $this->hasOne(CompanyBranch::class, 'company_id', 'company_id')->where('is_hq', true);
    }

    /**
     * Name without "Sdn Bhd" / "Berhad", for breadcrumbs and compact labels.
     */
    public function shortName(): string
    {
        return trim((string) preg_replace('/\s+(Sdn\.?\s*Bhd\.?|Berhad|Bhd\.?)$/i', '', $this->company_name));
    }

    /**
     * Two-letter avatar text: first letters of the first two words, or the
     * capitals of a single CamelCase word ("BankFirst" → "BF").
     */
    public function initials(): string
    {
        $words = str($this->shortName())->explode(' ')->filter()->values();

        if ($words->count() === 1 && preg_match_all('/\p{Lu}/u', $words[0], $capitals) >= 2) {
            return implode('', array_slice($capitals[0], 0, 2));
        }

        return $words->take(2)->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    }
}
