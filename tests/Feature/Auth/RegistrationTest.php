<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        ]);
    }
}
