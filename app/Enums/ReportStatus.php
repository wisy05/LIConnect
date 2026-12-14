<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * Status of a PROGRESS_REPORT.
 */
enum ReportStatus: string
{
    use HasStatusLabel;

    case Submitted = 'submitted';
    case Approved = 'approved';
    case Returned = 'returned';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::Approved => 'Approved',
            self::Returned => 'Returned',
        };
    }
}
