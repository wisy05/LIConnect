<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * Status of a LOGBOOK_ENTRY.
 */
enum LogbookStatus: string
{
    use HasStatusLabel;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Returned = 'returned';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Pending',
            self::Verified => 'Verified',
            self::Returned => 'Returned',
        };
    }
}
