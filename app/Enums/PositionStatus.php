<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * Status of an INTERNSHIP_POSITION.
 */
enum PositionStatus: string
{
    use HasStatusLabel;

    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Open => 'Open',
            self::Closed => 'Closed',
        };
    }
}
