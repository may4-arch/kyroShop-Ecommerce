<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Order;
use App\Models\UserAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class UserAddressController extends Controller
{
    /**
     * Display the authenticated customer's registered addresses.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Profile/Addresses', [
            'addresses' => $request->user()
                ->addresses()
                ->with('location:id,province,city')
                ->orderByDesc('id')
                ->get(),
            'locations' => Location::query()
                ->orderBy('province')
                ->orderBy('city')
                ->get(['id', 'province', 'city']),
        ]);
    }

    /**
     * Store a newly created address for the authenticated customer.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->user()->addresses()->create($this->validatedData($request));

        return back();
    }

    /**
     * Update an existing registered address owned by the customer.
     */
    public function update(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);

        $address->update($this->validatedData($request));

        return back();
    }

    /**
     * Remove a registered address owned by the customer if not used in orders.
     */
    public function destroy(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);

        if (Schema::hasTable('orders') && Order::query()->where('address_id', $address->id)->exists()) {
            return back()->withErrors([
                'delete' => 'Alamat ini sudah digunakan pada pesanan dan tidak dapat dihapus.',
            ]);
        }

        $address->delete();

        return back();
    }

    /**
     * Validate address payload shared by store and update.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'address' => ['required', 'string'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
    }
}
