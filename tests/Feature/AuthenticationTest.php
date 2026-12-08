<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_management_pages(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('san-pham.index'))->assertRedirect(route('login'));
        $this->get('/dang-nhap')->assertRedirect(route('login'));
    }

    public function test_user_can_sign_in_and_sign_out(): void
    {
        $user = User::factory()->create(['password' => 'Secret123!']);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Secret123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_only_administrators_can_manage_suppliers(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->get(route('nha-cung-cap.create'))->assertForbidden();
    }

    public function test_customer_registration_creates_customer_role_and_opens_customer_portal(): void
    {
        $this->post(route('customer.register.store'), [
            'name' => 'Nguyễn An',
            'email' => 'an@example.test',
            'phone' => '0912345678',
            'delivery_address' => '12 Đường Xanh, Đà Lạt',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('customer.orders.index'));

        $customer = User::where('email', 'an@example.test')->firstOrFail();
        $this->assertSame('customer', $customer->role);
        $this->assertAuthenticatedAs($customer);
        $this->get(route('customer.orders.index'))->assertOk();
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_customer_cannot_sign_in_through_the_management_portal(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'password' => 'Secret123!']);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'Secret123!',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_can_sign_in_and_sign_out_through_their_portal(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'password' => 'Secret123!']);

        $this->post(route('customer.login.store'), [
            'email' => $customer->email,
            'password' => 'Secret123!',
        ])->assertRedirect(route('customer.orders.index'));
        $this->assertAuthenticatedAs($customer);

        $this->post(route('customer.logout'))->assertRedirect(route('catalog.index'));
        $this->assertGuest();
    }

    public function test_inactive_customer_cannot_sign_in(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => false,
            'password' => 'Secret123!',
        ]);

        $this->post(route('customer.login.store'), [
            'email' => $customer->email,
            'password' => 'Secret123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
