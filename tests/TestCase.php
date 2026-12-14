<?php

namespace Tests;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Sign in as the seeded demo account for a role (requires $seed = true
     * or seeding DemoAccountSeeder in the test).
     */
    protected function signInAs(UserRole $role): User
    {
        $user = User::query()->where('email', DemoAccountSeeder::EMAILS[$role->value])->firstOrFail();

        $this->actingAs($user);

        return $user;
    }
}
