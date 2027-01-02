<?php

namespace App\Models;

use App\Models\Concerns\UsesCompanyDatabase;
use Database\Factories\CompanyBranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Branch / location of a company (ERD: COMPANY_BRANCH).
 */
#[Fillable(['company_id', 'branch_name', 'address', 'state', 'is_hq', 'branch_status'])]
class CompanyBranch extends Model
{
    /** @use HasFactory<CompanyBranchFactory> */
    use HasFactory;

    use UsesCompanyDatabase;
    
    protected $table = 'COMPANY_BRANCH';

    protected $primaryKey = 'branch_id';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_hq' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'company_id');
    }
}
