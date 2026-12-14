<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * SUPERVISOR_VISIT.visit_mode (matches CK_SUPERVISOR_VISIT_mode).
 */
enum VisitMode: string
{
    use HasStatusLabel;

    case Online = 'online';
    case Physical = 'physical';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Physical => 'Physical',
        };
    }
}
