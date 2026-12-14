<?php

namespace App\Enums;

use App\Enums\Concerns\HasStatusLabel;

/**
 * PERFORMANCE_EVALUATION.evaluation_status.
 */
enum EvaluationStatus: string
{
    use HasStatusLabel;

    case Draft = 'draft';
    case Submitted = 'submitted';

    /**
     * Text shown in the UI (badges, filters).
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
        };
    }
}
