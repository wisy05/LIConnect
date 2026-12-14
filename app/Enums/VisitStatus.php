<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * SUPERVISOR_VISIT.visit_status.
 */
enum VisitStatus: string
{
    use HasStatusLabel;

    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }
}
