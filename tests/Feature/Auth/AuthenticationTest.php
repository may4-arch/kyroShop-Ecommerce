<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_email(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('beranda', absolute: false));
    }

    public function test_users_can_authenticate_using_phone_number(): void
    {
        $user = User::factory()->create([
            'phone' => '081298765432',
        ]);

        $response = $this->post('/login', [
            'login' => '081298765432',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('beranda', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'login' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_authenticated_users_can_render_beranda_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/beranda');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Beranda'));
    }

    public function test_existing_user_can_authenticate_with_google_oauth(): void
    {
        config()->set('services.google.client_id', 'google-client-id');
        config()->set('services.google.client_secret', 'google-client-secret');

        $user = User::factory()->create(['email' => 'googleuser@example.com']);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-token']),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-sub-123',
                'name' => 'Google User',
                'email' => 'googleuser@example.com',
            ]),
        ]);

        $redirect = $this->get(route('auth.google.redirect', ['mode' => 'login']));
        $redirect->assertRedirect();
        $state = session('google_oauth_state');

        $this->get(route('auth.google.callback', ['state' => $state, 'code' => 'auth-code']))
            ->assertRedirect(route('beranda', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-sub-123', $user->fresh()->google_id);
    }
}
