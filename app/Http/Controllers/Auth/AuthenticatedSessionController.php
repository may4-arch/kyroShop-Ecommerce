<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('beranda', absolute: false));
    }

    /**
     * Redirect the user to Google's OAuth 2.0 consent screen.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));
        $mode = $request->query('mode') === 'register' ? 'register' : 'login';

        if ($clientId === '' || $clientSecret === '') {
            $fallbackRoute = $mode === 'register' ? 'register' : 'login';

            return redirect()->route($fallbackRoute)->with(
                'status',
                'Konfigurasi Google Client ID & Client Secret belum diisi di file .env.',
            );
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_mode', $mode);

        $redirectUri = trim((string) config('services.google.redirect')) ?: route('auth.google.callback');

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    /**
     * Handle the OAuth 2.0 callback from Google for login or prefilled registration.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $mode = $request->session()->pull('google_oauth_mode', 'login') === 'register' ? 'register' : 'login';
        $fallbackRoute = $mode === 'register' ? 'register' : 'login';

        if (
            $expectedState === ''
            || ! hash_equals($expectedState, (string) $request->query('state', ''))
            || ! $request->filled('code')
        ) {
            return redirect()->route($fallbackRoute)->with(
                'status',
                'Autentikasi Google dibatalkan atau tidak valid.',
            );
        }

        $redirectUri = trim((string) config('services.google.redirect')) ?: route('auth.google.callback');
        $sslVerify = ! ini_get('curl.cainfo') && is_file('C:/laragon/etc/ssl/cacert.pem')
            ? 'C:/laragon/etc/ssl/cacert.pem'
            : true;

        $tokenResponse = Http::withOptions(['verify' => $sslVerify])
            ->asForm()
            ->post('https://oauth2.googleapis.com/token', [
                'code' => (string) $request->query('code'),
                'client_id' => trim((string) config('services.google.client_id')),
                'client_secret' => trim((string) config('services.google.client_secret')),
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ]);

        $accessToken = (string) $tokenResponse->json('access_token', '');
        if (! $tokenResponse->successful() || $accessToken === '') {
            return redirect()->route($fallbackRoute)->with(
                'status',
                'Gagal mengambil token dari Google. Periksa Client ID & Client Secret.',
            );
        }

        $profileResponse = Http::withOptions(['verify' => $sslVerify])
            ->withToken($accessToken)
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        $googleId = (string) $profileResponse->json('sub', '');
        $email = Str::lower(trim((string) $profileResponse->json('email', '')));
        $name = trim((string) $profileResponse->json('name', ''));

        if (! $profileResponse->successful() || $googleId === '' || $email === '') {
            return redirect()->route($fallbackRoute)->with(
                'status',
                'Gagal membaca data akun Google Anda.',
            );
        }

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if ($user->google_id !== $googleId || $user->email_verified_at === null) {
                $user->update([
                    'google_id' => $googleId,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ]);
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->intended(route('beranda', absolute: false));
        }

        // Akun baru via Google: arahkan ke Register langsung ke step detail/address dengan data akun terisi otomatis
        $request->session()->put('google_register', [
            'google_id' => $googleId,
            'name' => $name !== '' ? $name : Str::before($email, '@'),
            'email' => $email,
        ]);

        return redirect()->route('register');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
