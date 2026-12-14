<?php

namespace App\Support;

/**
 * Maps a workflow status label to a badge tone, following the design system:
 * Success = Approved/Verified/Paid/Active · Warning = Pending/Under review ·
 * Danger = Rejected/Returned · Info = Submitted/In progress · Neutral = Draft/Closed.
 */
class Status
{
    /**
     * @var array<string, list<string>>
     */
    protected const TONES = [
        'success' => ['approved', 'verified', 'paid', 'active', 'accepted', 'confirmed', 'completed', 'reviewed', 'evaluated'],
        'warning' => ['pending', 'under review', 'in review', 'awaiting', 'awaiting payment', 'awaiting company', 'due soon', 'not paid', 'no hr account'],
        'brand' => ['interview', 'open'],
        'danger' => ['rejected', 'returned', 'overdue', 'declined', 'withdrawn', 'cancelled', 'suspended', 'not assigned'],
        'info' => ['submitted', 'in progress', 'ongoing', 'new', 'processing', 'invited', 'shortlisted', 'scheduled', 'online', 'physical'],
        'neutral' => ['draft', 'closed', 'not started', 'archived', 'inactive', 'hidden'],
    ];

    public static function tone(string $status): string
    {
        $status = strtolower(trim($status));

        foreach (self::TONES as $tone => $labels) {
            if (in_array($status, $labels, true)) {
                return $tone;
            }
        }

        return 'neutral';
    }
}
