<?php

namespace Tests\Unit;

use App\Support\AcademicSession;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AcademicSessionTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function dates(): array
    {
        return [
            'first day of the session' => ['2026-09-01', '2026/2027'],
            'December' => ['2026-12-30', '2026/2027'],
            'last day of the session' => ['2027-08-31', '2026/2027'],
            'next session' => ['2027-09-01', '2027/2028'],
        ];
    }

    #[DataProvider('dates')]
    public function test_the_session_runs_from_september_to_august(string $date, string $label): void
    {
        $this->assertSame($label, AcademicSession::current(CarbonImmutable::parse($date))->label());
    }
}
