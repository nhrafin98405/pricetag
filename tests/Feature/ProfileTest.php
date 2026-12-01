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

        // Original user record must remain.
        $this->assertDatabaseHas('users', [
            'id' => $originalUserId,
        ]);

        $deactivatedUser = User::find($originalUserId);

        $this->assertNotNull($deactivatedUser);
        $this->assertNotSame($originalEmail, $deactivatedUser->email);
        $this->assertNull($deactivatedUser->email_verified_at);
        $this->assertNull($deactivatedUser->remember_token);

        // Customer profile must be retained but deactivated.
        $profile = CustomerProfile::where('user_id', $originalUserId)->first();

        $this->assertNotNull($profile);
        $this->assertFalse($profile->status);
        $this->assertNotNull($profile->deactivated_at);
        $this->assertSame('customer', $profile->deactivation_source);

        // The original email must be available for a new account.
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
}
