<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Location;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'locations' => Location::query()
                ->orderBy('province')
                ->orderBy('city')
                ->get(['id', 'province', 'city']),
            'googleProfile' => session('google_register'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $googleProfile = $request->session()->get('google_register');
        $isGoogle = is_array($googleProfile)
            && ! empty($googleProfile['google_id'])
            && Str::lower((string) ($googleProfile['email'] ?? '')) === $validated['email'];

        $user = DB::transaction(function () use ($validated, $googleProfile, $isGoogle): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'google_id' => $isGoogle ? (string) $googleProfile['google_id'] : null,
                'email_verified_at' => $isGoogle ? now() : null,
                'phone' => $validated['phone'],
                'role' => 'customer',
                'password' => Hash::make(
                    $isGoogle && empty($validated['password'])
                        ? Str::random(32)
                        : (string) $validated['password'],
                ),
            ]);

            $user->addresses()->create([
                'location_id' => $validated['location_id'],
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['address_phone'],
                'address' => $validated['address'],
                'postal_code' => $validated['postal_code'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
            ]);

            return $user;
        });

        $request->session()->forget('google_register');

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('beranda', absolute: false));
    }
}
