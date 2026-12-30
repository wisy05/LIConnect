<?php

namespace App\Models;

use Database\Factories\AdministratorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * LI administrator profile (ERD: ADMINISTRATOR). An admin manages one
 * faculty's students and lecturers; a null faculty manages every faculty.
 */
#[Fillable(['user_id', 'full_name', 'faculty'])]
class Administrator extends Model
{
    /** @use HasFactory<AdministratorFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'ADMINISTRATOR';

    protected $primaryKey = 'admin_id';

    public $timestamps = false;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
