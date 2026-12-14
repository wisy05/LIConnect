<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * Status of an APPLICATION (APPLICATION.application_status).
 */
enum ApplicationStatus: string
{
    use HasStatusLabel;

    case Pending = 'pending';
    case Shortlisted = 'shortlisted';
    case Interview = 'interview';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Under Review',
            self::Shortlisted => 'Shortlisted',
            self::Interview => 'Interview',
            self::Accepted => 'Accepted',
            self::Rejected => 'Rejected',
            self::Withdrawn => 'Withdrawn',
        };
    }
}
