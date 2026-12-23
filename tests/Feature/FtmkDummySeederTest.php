<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\FtmkDummySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FtmkDummySeederTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_each_ftmk_dummy_account_can_sign_in_to_its_own_portal(): void
    {
        foreach (FtmkDummySeeder::EMAILS as $role => $email) {
            $user = User::query()->where('email', $email)->sole();

            $this->assertSame($role, $user->role->value);
            $this->post(route('login'), ['email' => $email, 'password' => FtmkDummySeeder::PASSWORD])
                ->assertRedirect(route($user->role->portal().'.dashboard'));
            $this->assertAuthenticatedAs($user);

            $this->post(route('logout'));
        }
    }

    public function test_running_the_seeder_again_does_not_duplicate_the_accounts(): void
    {
        $before = User::query()->count();

        $this->seed(FtmkDummySeeder::class);

        $this->assertSame($before, User::query()->count());
    }
}
