<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Database\Factories\ChangeApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One approval step (lecturer / admin / company) of a placement change request (ERD: CHANGE_APPROVAL).
 */
#[Fillable(['request_id', 'user_id', 'approver_role', 'decision', 'remarks', 'decided_at'])]
class ChangeApproval extends Model
{
    /** @use HasFactory<ChangeApprovalFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'CHANGE_APPROVAL';

    protected $primaryKey = 'approval_id';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision' => RequestStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PlacementChangeRequest, $this>
     */
    public function changeRequest(): BelongsTo
    {
        return $this->belongsTo(PlacementChangeRequest::class, 'request_id', 'request_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
