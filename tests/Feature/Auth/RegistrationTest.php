<?php

namespace Tests\Feature\Auth;

use App\Mail\RegistrationThankYouMail;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_new_users_can_register(): void
    {
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();

        $response->assertRedirect('/dashboard');

        $user = User::where('email', 'test@example.com')->first();

        $this->assertNotNull($user);

        $this->assertTrue($user->hasRole('Customer'));

        $this->assertNotNull($user->customerProfile);

        $this->assertDatabaseHas('customer_profiles', [
            'user_id' => $user->id,
            'membership_opt_in' => false,
        ]);

        Mail::assertQueued(
            RegistrationThankYouMail::class,
            function (RegistrationThankYouMail $mail) use ($user) {
                return $mail->hasTo('test@example.com')
                    && $mail->envelope()->subject
                    === 'Welcome to PriceTag – Complete Your Membership Preference';
            }
        );
    }

    public function test_registration_welcome_email_is_not_sent_when_registration_fails(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $response = $this->post('/register', [
            'name' => 'Duplicate User',
            'email' => 'existing@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('email');

        $this->assertGuest();

        Mail::assertNothingQueued();
    }
}
