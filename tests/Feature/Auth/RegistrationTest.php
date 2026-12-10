<?php

namespace Tests\Feature\Auth;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        Location::factory()->create([
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
        ]);

        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_with_account_and_address(): void
    {
        $location = Location::factory()->create([
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
        ]);

        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
            'location_id' => $location->id,
            'recipient_name' => 'Budi Santoso',
            'address_phone' => '081234567890',
            'address' => 'Jl. Sudirman No. 10, RT 01/RW 02',
            'postal_code' => '12190',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('beranda', absolute: false));

        $this->assertDatabaseHas('users', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
        ]);

        $user = User::query()->where('email', 'budi@example.com')->firstOrFail();

        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $user->id,
            'location_id' => $location->id,
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'address' => 'Jl. Sudirman No. 10, RT 01/RW 02',
            'postal_code' => '12190',
        ]);
    }

    public function test_registration_requires_phone_and_address_fields(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'phone',
            'location_id',
            'recipient_name',
            'address_phone',
            'address',
        ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('user_addresses', 0);
    }

    public function test_registration_rejects_duplicate_phone_number(): void
    {
        User::factory()->create(['phone' => '081234567890']);
        $location = Location::factory()->create();

        $response = $this->post('/register', [
            'name' => 'Another User',
            'email' => 'another@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
            'location_id' => $location->id,
            'recipient_name' => 'Another User',
            'address_phone' => '081234567890',
            'address' => 'Jl. Merdeka No. 5',
        ]);

        $response->assertSessionHasErrors(['phone']);
        $this->assertGuest();
        $this->assertDatabaseCount('user_addresses', 0);
    }

    public function test_new_user_with_google_redirects_to_prefilled_register_and_completes_address(): void
    {
        config()->set('services.google.client_id', 'google-client-id');
        config()->set('services.google.client_secret', 'google-client-secret');
        $location = Location::factory()->create();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-token']),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-sub-new',
                'name' => 'Siti Google',
                'email' => 'siti.google@example.com',
            ]),
        ]);

        $this->get(route('auth.google.redirect', ['mode' => 'register']))->assertRedirect();
        $state = session('google_oauth_state');

        $this->get(route('auth.google.callback', ['state' => $state, 'code' => 'auth-code']))
            ->assertRedirect(route('register'));

        $this->get(route('register'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Auth/Register')
                ->where('googleProfile.google_id', 'google-sub-new')
                ->where('googleProfile.name', 'Siti Google')
                ->where('googleProfile.email', 'siti.google@example.com')
            );

        $this->post('/register', [
            'name' => 'Siti Google',
            'email' => 'siti.google@example.com',
            'phone' => '081299998888',
            'location_id' => $location->id,
            'recipient_name' => 'Siti Google',
            'address_phone' => '081299998888',
            'address' => 'Jl. Pajajaran No. 77',
            'postal_code' => '16143',
        ])->assertRedirect(route('beranda', absolute: false));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'siti.google@example.com',
            'google_id' => 'google-sub-new',
        ]);
        $this->assertDatabaseHas('user_addresses', [
            'recipient_name' => 'Siti Google',
            'address' => 'Jl. Pajajaran No. 77',
        ]);
    }
}
