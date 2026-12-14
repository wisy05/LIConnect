<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * Status / decision of company requests, placement change requests and their approval steps.
 */
enum RequestStatus: string
{
    use HasStatusLabel;

    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }
}
