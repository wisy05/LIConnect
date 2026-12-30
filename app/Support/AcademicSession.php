<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * A UTeM academic session, which runs from 1 September to 31 August
 * (e.g. 2026/2027 = 1 Sep 2026 – 31 Aug 2027).
 */
class AcademicSession
{
    public function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
    ) {}

    /**
     * The session that contains $date (today by default).
     */
    public static function current(?CarbonInterface $date = null): self
    {
        $date = CarbonImmutable::parse($date ?? today());
        $startYear = $date->month >= 9 ? $date->year : $date->year - 1;

        return new self(
            CarbonImmutable::create($startYear, 9, 1)->startOfDay(),
            CarbonImmutable::create($startYear + 1, 8, 31)->endOfDay(),
        );
    }

    /**
     * e.g. "2026/2027".
     */
    public function label(): string
    {
        return $this->start->year.'/'.$this->end->year;
    }
}
