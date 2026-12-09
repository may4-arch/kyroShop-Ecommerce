<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\LocationMarket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LocationMarketController extends Controller
{
    /**
     * Display a listing of company market locations.
     */
    public function index(): Response
    {
        return Inertia::render('admin/location_market/Index', [
            'markets' => LocationMarket::query()
                ->with('location:id,province,city')
                ->orderByDesc('main_branch')
                ->orderByDesc('id')
                ->get(['id', 'location_id', 'main_branch', 'email', 'phone']),
            'locations' => Location::query()
                ->orderBy('province')
                ->orderBy('city')
                ->get(['id', 'province', 'city']),
        ]);
    }

    /**
     * Store a newly created market location in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);

        DB::transaction(function () use ($validated): void {
            $market = LocationMarket::create($validated);

            if ($market->main_branch) {
                LocationMarket::query()->where('id', '!=', $market->id)->update(['main_branch' => false]);
            }
        });

        return redirect()->route('partner.location-market.index');
    }

    /**
     * Show the form for editing the specified market location.
     */
    public function edit(LocationMarket $location_market): Response
    {
        $location_market->load('location:id,province,city');

        return Inertia::render('admin/location_market/Edit', [
            'market' => $location_market,
            'locations' => Location::query()
                ->orderBy('province')
                ->orderBy('city')
                ->get(['id', 'province', 'city']),
        ]);
    }

    /**
     * Update the specified market location in storage.
     */
    public function update(Request $request, LocationMarket $location_market): RedirectResponse
    {
        $validated = $this->validatedData($request);

        DB::transaction(function () use ($location_market, $validated): void {
            $location_market->update($validated);

            if ($location_market->main_branch) {
                LocationMarket::query()->where('id', '!=', $location_market->id)->update(['main_branch' => false]);
            }
        });

        return redirect()->route('partner.location-market.index');
    }

    /**
     * Remove the specified market location from storage.
     */
    public function destroy(LocationMarket $location_market): RedirectResponse
    {
        $location_market->delete();

        return redirect()->route('partner.location-market.index');
    }

    /**
     * Validate market location payload shared by store and update.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'main_branch' => ['boolean'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
        ]);

        $validated['main_branch'] = (bool) ($validated['main_branch'] ?? false);

        return $validated;
    }
}
