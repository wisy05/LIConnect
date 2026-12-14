<?php

namespace Tests\Unit;

use App\Support\ClaimPolicy;
use PHPUnit\Framework\TestCase;

class ClaimPolicyTest extends TestCase
{
    public function test_mileage_uses_the_per_km_rate(): void
    {
        $this->assertSame(266.0, ClaimPolicy::mileage(760));
    }

    public function test_capping_follows_the_2026_table_by_state(): void
    {
        $this->assertSame(550, ClaimPolicy::capFor('Kuala Lumpur'));
        $this->assertSame(550, ClaimPolicy::capFor('Putrajaya'));
        $this->assertSame(700, ClaimPolicy::capFor('Selangor'));
        $this->assertSame(950, ClaimPolicy::capFor('Johor'));
        $this->assertSame(2000, ClaimPolicy::capFor('Penang'));
        $this->assertSame(2700, ClaimPolicy::capFor('Labuan'));
        $this->assertSame(0, ClaimPolicy::capFor('Melaka'));
        $this->assertNull(ClaimPolicy::capFor(null));
    }

    public function test_cyberjaya_and_bangi_use_the_kuala_lumpur_capping(): void
    {
        $this->assertSame(550, ClaimPolicy::capFor('Selangor', 'Persiaran Multimedia, 63000 Cyberjaya'));
        $this->assertSame(550, ClaimPolicy::capFor('Selangor', 'Bandar Baru Bangi branch'));
        $this->assertSame(700, ClaimPolicy::capFor('Selangor', 'Shah Alam branch'));
    }

    public function test_capping_is_inclusive_and_unknown_capping_is_over(): void
    {
        $this->assertFalse(ClaimPolicy::exceedsLimit(950, 950));
        $this->assertTrue(ClaimPolicy::exceedsLimit(950.01, 950));
        $this->assertTrue(ClaimPolicy::exceedsLimit(0.01, 0));
        $this->assertTrue(ClaimPolicy::exceedsLimit(10, null));
    }

    public function test_remaining_never_goes_negative(): void
    {
        $this->assertSame(130.0, ClaimPolicy::remaining(420, 550));
        $this->assertSame(0.0, ClaimPolicy::remaining(650, 550));
    }
}
