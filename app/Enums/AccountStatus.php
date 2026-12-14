<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * USER_ACCOUNT.account_status (invited = company HR has not activated yet).
 */
enum AccountStatus: string
{
    use HasStatusLabel;

    case Active = 'active';
    case Invited = 'invited';
    case Suspended = 'suspended';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Invited => 'Invited',
            self::Suspended => 'Suspended',
        };
    }
}
