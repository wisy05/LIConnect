<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FormSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_login_rejects_invalid_credentials(): void
    {
        $this->post(route('login.store'), ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_authenticates_and_redirects_to_the_student_portal(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_student_registration_requires_a_utem_email(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ali Bin Abu',
            'matric_no' => 'B032520099',
            'email' => 'ali@gmail.com',
            'programme' => 'BITS',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_student_can_register_with_a_utem_email(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ali Bin Abu',
            'matric_no' => 'B032520099',
            'email' => 'b032520099@student.utem.edu.my',
            'programme' => 'BITS',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $user = User::query()->where('email', 'b032520099@student.utem.edu.my')->firstOrFail();

        $this->assertSame(UserRole::Student, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password_hash));
        $this->assertDatabaseHas('STUDENT', [
            'user_id' => $user->user_id,
            'matric_no' => 'B032520099',
            'full_name' => 'Ali Bin Abu',
            'programme' => 'BITS',
            'faculty' => 'FTMK',
        ]);
    }

    public function test_students_from_every_utem_faculty_can_register(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('FTKM – Faculty of Mechanical Technology and Engineering')
            ->assertSee('BMKU – Bachelor of Mechanical Engineering with Honours')
            ->assertSee('BTEC – Bachelor of Technopreneurship with Honours');

        $this->post(route('register.store'), [
            'name' => 'Siti Mekanikal',
            'matric_no' => 'B092410001',
            'email' => 'b092410001@student.utem.edu.my',
            'programme' => 'BMKU',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('STUDENT', ['matric_no' => 'B092410001', 'programme' => 'BMKU', 'faculty' => 'FTKM']);
    }

    public function test_unknown_programmes_are_rejected(): void
    {
        $this->post(route('register.store'), [
            'name' => 'X',
            'matric_no' => 'B000000001',
            'email' => 'b000000001@student.utem.edu.my',
            'programme' => 'XXXX',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertSessionHasErrors('programme');
    }

    public function test_registered_student_can_log_in(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ali Bin Abu',
            'matric_no' => 'B032520099',
            'email' => 'b032520099@student.utem.edu.my',
            'programme' => 'BITS',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->post(route('login.store'), ['email' => 'b032520099@student.utem.edu.my', 'password' => 'password123'])
            ->assertRedirect(route('student.dashboard'));
        $this->get(route('student.dashboard'))->assertOk()->assertSee('Welcome back, Ali');
    }

    public function test_each_role_is_sent_to_its_own_portal_after_login(): void
    {
        foreach (DemoAccountSeeder::EMAILS as $role => $email) {
            $this->post(route('login.store'), ['email' => $email, 'password' => DemoAccountSeeder::passwordFor($email)])
                ->assertRedirect(route(UserRole::from($role)->portal().'.dashboard'));

            $this->post(route('logout'));
        }
    }

    public function test_suspended_account_cannot_log_in(): void
    {
        $user = User::factory()->suspended()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_student_registration_rejects_an_existing_email(): void
    {
        User::factory()->create(['email' => 'b032520099@student.utem.edu.my']);

        $this->post(route('register.store'), [
            'name' => 'Ali Bin Abu',
            'matric_no' => 'B032520099',
            'email' => 'b032520099@student.utem.edu.my',
            'programme' => 'BITS',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_student_registration_rejects_an_existing_matric_number(): void
    {
        $user = User::factory()->create();
        DB::table('STUDENT')->insert(['user_id' => $user->user_id, 'matric_no' => 'B032520099', 'full_name' => 'Existing Student']);

        $this->post(route('register.store'), [
            'name' => 'Ali Bin Abu',
            'matric_no' => 'B032520099',
            'email' => 'b032520099@student.utem.edu.my',
            'programme' => 'BITS',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('matric_no');
    }

    public function test_forgot_password_shows_confirmation(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'student@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');
    }

    public function test_password_can_be_reset_with_the_emailed_link(): void
    {
        Notification::fake();
        $email = DemoAccountSeeder::EMAILS['student'];

        $this->post(route('password.email'), ['email' => $email]);

        $user = User::query()->where('email', $email)->firstOrFail();
        $token = null;

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $email]))->assertOk();

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password_hash));
    }
}
