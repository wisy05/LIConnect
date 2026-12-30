<?php

namespace App\Models;

use App\Enums\LogbookStatus;
use Database\Factories\LogbookEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Daily logbook entry (ERD: LOGBOOK_ENTRY).
 */
#[Fillable(['placement_id', 'entry_date', 'working_hours', 'tasks_description', 'skills_learned', 'attachment_path', 'entry_status', 'sv_comment', 'submitted_at', 'verified_at'])]
class LogbookEntry extends Model
{
    /** @use HasFactory<LogbookEntryFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'LOGBOOK_ENTRY';

    protected $primaryKey = 'entry_id';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'working_hours' => 'decimal:1',
            'entry_status' => LogbookStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Placement, $this>
     */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class, 'placement_id', 'placement_id');
    }

    /** @return HasMany<LogbookEntryHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(LogbookEntryHistory::class, 'entry_id', 'entry_id')->orderBy('revision_no');
    }
}
