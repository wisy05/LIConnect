<?php

namespace App\Models;

use Database\Factories\ClaimItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Line item of an expense claim (ERD: CLAIM_ITEM).
 */
#[Fillable(['claim_id', 'item_type', 'description', 'amount', 'receipt_path'])]
class ClaimItem extends Model
{
    /** @use HasFactory<ClaimItemFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'CLAIM_ITEM';

    protected $primaryKey = 'item_id';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<ExpenseClaim, $this>
     */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(ExpenseClaim::class, 'claim_id', 'claim_id');
    }
}
