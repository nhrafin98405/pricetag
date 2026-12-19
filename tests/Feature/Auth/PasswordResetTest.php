<?php

namespace Tests\Feature\Auth;

use App\Mail\RegistrationThankYouMail;
use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class
        );
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function ($notification) use ($user) {
                $response = $this->get(
                    '/reset-password/' .
                    $notification->token .
                    '?email=' .
                    urlencode($user->email)
                );

                $response->assertStatus(200);

                return true;
            }
        );
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function ($notification) use ($user) {
                $response = $this->post('/reset-password', [
                    'token' => $notification->token,
                    'email' => $user->email,
                    'password' => 'password',
                    'password_confirmation' => 'password',
                ]);

                $response
                    ->assertSessionHasNoErrors()
                    ->assertRedirect(route('login'));

                return true;
            }
        );

        // Ordinary Forgot Password must not send a welcome email.
        Mail::assertNothingQueued();
    }

    public function test_admin_created_customer_receives_welcome_email_after_first_password_setup(): void
    {
        Notification::fake();
        Mail::fake();

        $user = User::factory()->create();

        CustomerProfile::create([
            'user_id' => $user->id,
            'customer_code' => 'TEST-' . Str::uuid(),
            'first_name' => 'Admin',
            'last_name' => 'Customer',
            'password_setup_status' => 'sent',
            'password_setup_sent_at' => now(),
        ]);

        $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function ($notification) use ($user) {
                $response = $this->post('/reset-password', [
                    'token' => $notification->token,
                    'email' => $user->email,
                    'password' => 'password',
                    'password_confirmation' => 'password',
                ]);

                $response
                    ->assertSessionHasNoErrors()
                    ->assertRedirect(route('login'));

                return true;
            }
        );

        $this->assertDatabaseHas('customer_profiles', [
            'user_id' => $user->id,
            'password_setup_status' => 'completed',
        ]);

        Mail::assertQueued(
            RegistrationThankYouMail::class,
            function ($mail) use ($user) {
                return $mail->hasTo($user->email);
            }
        );
    }

    public function test_completed_customer_does_not_receive_welcome_email_again(): void
    {
        Notification::fake();
        Mail::fake();

        $user = User::factory()->create();

        CustomerProfile::create([
            'user_id' => $user->id,
            'customer_code' => 'TEST-' . Str::uuid(),
            'first_name' => 'Completed',
            'last_name' => 'Customer',
            'password_setup_status' => 'completed',
            'password_setup_sent_at' => now()->subDays(2),
            'password_setup_completed_at' => now()->subDays(1),
        ]);

        $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function ($notification) use ($user) {
                $response = $this->post('/reset-password', [
                    'token' => $notification->token,
                    'email' => $user->email,
                    'password' => 'password',
                    'password_confirmation' => 'password',
                ]);

                $response
                    ->assertSessionHasNoErrors()
                    ->assertRedirect(route('login'));

                return true;
            }
        );

        Mail::assertNothingQueued();
    }
}
