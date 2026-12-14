<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * Status of an EXPENSE_CLAIM (approved = awaiting bursary payment).
 */
enum ClaimStatus: string
{
    use HasStatusLabel;

    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Paid = 'paid';
    case Rejected = 'rejected';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Pending',
            self::Approved => 'Awaiting Payment',
            self::Paid => 'Paid',
            self::Rejected => 'Rejected',
        };
    }
}
