<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * Lifecycle of a PLACEMENT: confirmed by company → approved by admin → completed.
 */
enum PlacementStatus: string
{
    use HasStatusLabel;

    case Pending = 'pending';
    case Active = 'active';
    case Completed = 'completed';
    case Rejected = 'rejected';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Active => 'Ongoing',
            self::Completed => 'Completed',
            self::Rejected => 'Rejected',
        };
    }
}
