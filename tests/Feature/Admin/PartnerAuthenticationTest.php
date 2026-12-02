<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/loginPartner');

        $response->assertStatus(200);
    }

    public function test_admin_can_authenticate_and_access_dashboard_partner(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->post('/loginPartner', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('partner.dashboard', absolute: false));

        $this->get('/DashboardPartner')->assertStatus(200);
    }

    public function test_customer_cannot_authenticate_via_partner_login(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->post('/loginPartner', [
            'email' => $customer->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_partner_login_when_accessing_dashboard_partner(): void
    {
        $response = $this->get('/DashboardPartner');

        $response->assertRedirect(route('partner.login'));
    }

    public function test_customer_receives_forbidden_on_dashboard_partner(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->get('/DashboardPartner');

        $response->assertForbidden();
    }

    public function test_admin_model_scopes_to_admin_role_only(): void
    {
        User::factory()->create(['role' => 'customer']);
        User::factory()->admin()->create(['email' => 'boss@example.com']);

        $this->assertSame(1, Admin::query()->count());
        $this->assertSame('boss@example.com', Admin::query()->first()->email);
    }

    public function test_admin_can_logout_from_partner_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/logoutPartner');

        $this->assertGuest();
        $response->assertRedirect(route('partner.login'));
    }
}
