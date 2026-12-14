<?php

namespace App\Enums\Concerns;

use App\Support\Status;

/**
 * Shared helpers for string-backed status enums that define label().
 */
trait HasStatusLabel
{
    /**
     * Badge tone for this status (success, warning, danger, info, brand, neutral).
     */
    public function tone(): string
    {
        return Status::tone($this->label());
    }

    /**
     * @return array<string, string> value => label, for selects and filters.
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
