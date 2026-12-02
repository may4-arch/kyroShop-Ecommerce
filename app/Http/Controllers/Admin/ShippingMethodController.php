<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreShippingMethodRequest;
use App\Http\Requests\Admin\UpdateShippingMethodRequest;
use App\Models\ShippingMethod;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ShippingMethodController extends Controller
{
    /**
     * Display a listing of the shipping methods.
     */
    public function index(): Response
    {
        return Inertia::render('admin/Shipping/Index', [
            'shippings' => ShippingMethod::query()
                ->orderByDesc('id')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created shipping method in storage.
     */
    public function store(StoreShippingMethodRequest $request): RedirectResponse
    {
        ShippingMethod::create($request->validated());

        return redirect()->route('partner.shipping.index');
    }

    /**
     * Show the form for editing the specified shipping method.
     */
    public function edit(ShippingMethod $shipping): Response
    {
        return Inertia::render('admin/Shipping/Edit', [
            'shipping' => $shipping->only(['id', 'name']),
        ]);
    }

    /**
     * Update the specified shipping method in storage.
     */
    public function update(UpdateShippingMethodRequest $request, ShippingMethod $shipping): RedirectResponse
    {
        $shipping->update($request->validated());

        return redirect()->route('partner.shipping.index');
    }

    /**
     * Remove the specified shipping method from storage.
     */
    public function destroy(ShippingMethod $shipping): RedirectResponse
    {
        $shipping->delete();

        return redirect()->route('partner.shipping.index');
    }
}
