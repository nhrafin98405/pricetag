<?php

namespace Tests\Feature\Admin;

use App\Mail\RegistrationThankYouMail;
use App\Models\CustomerProfile;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create();

        $this->admin->assignRole(
            Role::findByName('Super Admin', 'web')
        );

        $this->actingAs($this->admin);

        Notification::fake();
        Mail::fake();
    }

    private function customerData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Test Customer',
            'last_name' => 'Account',
            'email' => 'customer@example.com',
            'phone' => '01712345678',
            'gender' => 'male',
            'status' => 1,
        ], $overrides);
    }

    private function createCustomer(
        string $email = 'existing@example.com',
        string $passwordSetupStatus = 'sent',
        bool $active = true
    ): User {
        $customer = User::factory()->create([
            'name' => 'Existing Customer',
            'email' => $email,
        ]);

        $customer->assignRole('Customer');

        CustomerProfile::create([
            'user_id' => $customer->id,
            'customer_code' => 'CUS-TEST-' . $customer->id,
            'first_name' => 'Existing',
            'last_name' => 'Customer',
            'gender' => 'male',
            'avatar' => 'male',
            'status' => $active,
            'marketing_email_opt_in' => false,
            'membership_opt_in' => false,
            'password_setup_status' => $passwordSetupStatus,
            'password_setup_sent_at' => now(),
        ]);

        return $customer;
    }

    public function test_admin_can_create_customer_and_send_only_password_setup_invitation(): void
    {
        $response = $this->post(
            route('admin.customers.store'),
            $this->customerData()
        );

        $customer = User::where(
            'email',
            'customer@example.com'
        )->firstOrFail();

        $response->assertRedirect(
            route('admin.customers.show', $customer->id)
        );

        $response->assertSessionHas(
            'success',
            'Customer created and password setup invitation submitted successfully.'
        );

        $this->assertDatabaseHas('customer_profiles', [
            'user_id' => $customer->id,
            'gender' => 'male',
            'avatar' => 'male',
            'status' => true,
            'marketing_email_opt_in' => false,
            'membership_opt_in' => false,
            'password_setup_status' => 'sent',
        ]);

        $this->assertNotNull(
            $customer->customerProfile->password_setup_sent_at
        );

        Notification::assertSentTo(
            $customer,
            ResetPassword::class
        );

        Mail::assertNothingQueued();

        Mail::assertNotQueued(
            RegistrationThankYouMail::class
        );
    }

    public function test_admin_can_resend_password_setup_invitation(): void
    {
        $customer = $this->createCustomer();

        $response = $this->post(
            route(
                'admin.customers.resend-invitation',
                $customer
            )
        );

        $response->assertRedirect(
            route('admin.customers.show', $customer->id)
        );

        $response->assertSessionHas(
            'success',
            'Password setup invitation submitted successfully.'
        );

        $this->assertDatabaseHas('customer_profiles', [
            'user_id' => $customer->id,
            'password_setup_status' => 'sent',
        ]);

        Notification::assertSentTo(
            $customer,
            ResetPassword::class
        );

        Mail::assertNothingQueued();
    }

    public function test_email_change_invalidates_old_setup_token_and_sends_new_invitation(): void
    {
        $customer = $this->createCustomer();

        $oldToken = Password::broker()->createToken($customer);

        $response = $this->put(
            route('admin.customers.update', $customer->id),
            $this->customerData([
                'first_name' => 'Updated Customer',
                'last_name' => 'Account',
                'email' => 'updated@example.com',
            ])
        );

        $customer->refresh();

        $profile = $customer->customerProfile;

        $response->assertRedirect(
            route('admin.customers.show', $customer->id)
        );

        $response->assertSessionHas(
            'success',
            'Customer updated and new password setup invitation submitted successfully.'
        );

        $this->assertSame(
            'updated@example.com',
            $customer->email
        );

        $this->assertSame(
            'sent',
            $profile->password_setup_status
        );

        $this->assertFalse(
            Password::broker()->tokenExists($customer, $oldToken),
            'The previous password setup token must be invalidated.'
        );

        $this->assertDatabaseHas('customer_profiles', [
            'user_id' => $customer->id,
            'password_setup_status' => 'sent',
        ]);

        Notification::assertSentTo(
            $customer,
            ResetPassword::class
        );

        Mail::assertNothingQueued();
    }

    public function test_completed_customer_does_not_receive_another_setup_invitation(): void
    {
        $customer = $this->createCustomer(
            'completed@example.com',
            'completed'
        );

        $response = $this->post(
            route(
                'admin.customers.resend-invitation',
                $customer
            )
        );

        $response->assertRedirect(
            route('admin.customers.show', $customer->id)
        );

        $response->assertSessionHas(
            'info',
            'This customer has already completed password setup.'
        );

        Notification::assertNothingSent();

        Mail::assertNothingQueued();
    }

    public function test_inactive_customer_cannot_receive_resend_invitation(): void
    {
        $customer = $this->createCustomer(
            'inactive@example.com',
            'sent',
            false
        );

        $response = $this->post(
            route(
                'admin.customers.resend-invitation',
                $customer
            )
        );

        $response->assertRedirect(
            route('admin.customers.show', $customer->id)
        );

        $response->assertSessionHas(
            'error',
            'Cannot send an invitation to an inactive customer.'
        );

        Notification::assertNothingSent();

        Mail::assertNothingQueued();
    }
}
