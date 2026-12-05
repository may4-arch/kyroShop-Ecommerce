<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVoucherRequest;
use App\Http\Requests\Admin\UpdateVoucherRequest;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoucherController extends Controller
{
    /**
     * Display a listing of the vouchers.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $type = (string) $request->query('type', '');

        $vouchers = Voucher::query()
            ->when($search !== '', fn ($query) => $query->where('code', 'like', "%{$search}%"))
            ->when(in_array($type, ['percent', 'fixed'], true), fn ($query) => $query->where('type', $type))
            ->orderByDesc('id')
            ->paginate(15, ['id', 'code', 'type', 'type_voucher', 'value', 'min_order', 'quota', 'start_date', 'end_date'])
            ->withQueryString();

        return Inertia::render('admin/Vouchers/Index', [
            'vouchers' => $vouchers,
            'filters' => [
                'search' => $search,
                'type' => $type,
            ],
        ]);
    }

    /**
     * Show the form for creating a new voucher.
     */
    public function create(): Response
    {
        return Inertia::render('admin/Vouchers/Create');
    }

    /**
     * Store a newly created voucher in storage.
     */
    public function store(StoreVoucherRequest $request): RedirectResponse
    {
        Voucher::create($request->validated());

        return redirect()->route('partner.vouchers.index');
    }

    /**
     * Show the form for editing the specified voucher.
     */
    public function edit(Voucher $voucher): Response
    {
        return Inertia::render('admin/Vouchers/Edit', [
            'voucher' => [
                'id' => $voucher->id,
                'code' => $voucher->code,
                'type' => $voucher->type,
                'type_voucher' => $voucher->type_voucher ?? 'general',
                'value' => $voucher->value,
                'min_order' => $voucher->min_order,
                'quota' => $voucher->quota,
                'start_date' => $voucher->start_date?->format('Y-m-d'),
                'end_date' => $voucher->end_date?->format('Y-m-d'),
            ],
        ]);
    }

    /**
     * Update the specified voucher in storage.
     */
    public function update(UpdateVoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $voucher->update($request->validated());

        return redirect()->route('partner.vouchers.index');
    }

    /**
     * Remove the specified voucher from storage.
     */
    public function destroy(Voucher $voucher): RedirectResponse
    {
        $voucher->delete();

        return redirect()->route('partner.vouchers.index');
    }
}
