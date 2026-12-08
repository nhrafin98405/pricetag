<?php

namespace Tests\Feature;

use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(): User
    {
        $role = Role::firstOrCreate([
            'name' => 'Customer',
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create();

        $user->assignRole($role);

        CustomerProfile::create([
            'user_id' => $user->id,
            'customer_code' => 'CUS-TEST-' . $user->id,
            'status' => true,
            'marketing_email_opt_in' => false,
        ]);

        return $user;
    }

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_deactivate_their_account_and_release_email(): void
    {
        $user = $this->createCustomer();

        $originalEmail = $user->email;
        $originalUserId = $user->id;

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();

        $this->assertDatabaseHas('users', [
            'id' => $originalUserId,
        ]);

        $deactivatedUser = User::find($originalUserId);

        $this->assertNotNull($deactivatedUser);
        $this->assertNotSame($originalEmail, $deactivatedUser->email);
        $this->assertNull($deactivatedUser->email_verified_at);
        $this->assertNull($deactivatedUser->remember_token);

        $profile = CustomerProfile::where('user_id', $originalUserId)->first();

        $this->assertNotNull($profile);
        $this->assertFalse($profile->status);
        $this->assertNotNull($profile->deactivated_at);
        $this->assertSame('customer', $profile->deactivation_source);

        $newUser = User::factory()->create([
            'email' => $originalEmail,
        ]);

        $this->assertSame($originalEmail, $newUser->email);
    }

    public function test_correct_password_must_be_provided_to_deactivate_account(): void
    {
        $user = $this->createCustomer();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());

        $profile = CustomerProfile::where('user_id', $user->id)->first();

        $this->assertNotNull($profile);
        $this->assertTrue($profile->status);
        $this->assertNull($profile->deactivated_at);
    }

    public function test_customer_can_opt_in_to_marketing_emails(): void
    {
        $customer = $this->createCustomer();

        $response = $this
            ->actingAs($customer)
            ->patch(route('profile.marketing-email-preferences.update'), [
                'marketing_email_opt_in' => true,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $profile = CustomerProfile::where('user_id', $customer->id)->firstOrFail();

        $this->assertTrue($profile->marketing_email_opt_in);
        $this->assertNotNull($profile->marketing_email_opted_in_at);
        $this->assertNull($profile->marketing_email_unsubscribed_at);
    }

    public function test_customer_can_opt_out_of_marketing_emails(): void
    {
        $customer = $this->createCustomer();

        $profile = CustomerProfile::where('user_id', $customer->id)->firstOrFail();

        $profile->update([
            'marketing_email_opt_in' => true,
            'marketing_email_opted_in_at' => now(),
        ]);

        $response = $this
            ->actingAs($customer)
            ->patch(route('profile.marketing-email-preferences.update'), [
                'marketing_email_opt_in' => false,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $profile->refresh();

        $this->assertFalse($profile->marketing_email_opt_in);
        $this->assertNotNull($profile->marketing_email_opted_in_at);
        $this->assertNotNull($profile->marketing_email_unsubscribed_at);
    }

    public function test_customer_can_opt_in_again_after_unsubscribing(): void
    {
        $customer = $this->createCustomer();

        $profile = CustomerProfile::where('user_id', $customer->id)->firstOrFail();

        $profile->update([
            'marketing_email_opt_in' => false,
            'marketing_email_opted_in_at' => now()->subDays(10),
            'marketing_email_unsubscribed_at' => now()->subDays(2),
        ]);

        $response = $this
            ->actingAs($customer)
            ->patch(route('profile.marketing-email-preferences.update'), [
                'marketing_email_opt_in' => true,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $profile->refresh();

        $this->assertTrue($profile->marketing_email_opt_in);
        $this->assertNotNull($profile->marketing_email_opted_in_at);
        $this->assertNull($profile->marketing_email_unsubscribed_at);
    }

    public function test_non_customer_cannot_change_marketing_email_preferences(): void
    {
        $adminRole = Role::firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);

        $admin = User::factory()->create();

        $admin->assignRole($adminRole);

        $response = $this
            ->actingAs($admin)
            ->patch(route('profile.marketing-email-preferences.update'), [
                'marketing_email_opt_in' => true,
            ]);

        $response->assertForbidden();
    }
}
