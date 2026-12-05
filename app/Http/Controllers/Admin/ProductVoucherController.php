<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductVoucherRequest;
use App\Http\Requests\Admin\UpdateProductVoucherRequest;
use App\Models\Product;
use App\Models\ProductVoucher;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ProductVoucherController extends Controller
{
    /**
     * Display a listing of product vouchers.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $productVouchers = ProductVoucher::query()
            ->with([
                'product:id,name,sales_price',
                'voucher:id,code,type,value',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->whereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('voucher', fn ($q) => $q->where('code', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(15, ['id', 'id_product', 'id_voucher', 'qty_min', 'qty_max', 'total_price'])
            ->withQueryString();

        return Inertia::render('admin/ProductVoucher/Index', [
            'productVouchers' => $productVouchers,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show the form for creating a new product voucher.
     */
    public function create(): Response
    {
        return Inertia::render('admin/ProductVoucher/Create', [
            'products' => Product::query()
                ->orderBy('name')
                ->get(['id', 'name', 'sales_price']),
            'vouchers' => Voucher::query()
                ->when(
                    Schema::hasColumn('vouchers', 'type_voucher'),
                    fn ($q) => $q->where('type_voucher', 'products'),
                )
                ->orderBy('code')
                ->get(['id', 'code', 'type', 'value']),
        ]);
    }

    /**
     * Store a newly created product voucher in storage.
     */
    public function store(StoreProductVoucherRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        ProductVoucher::create([
            ...$validated,
            'total_price' => $this->calculateTotalPrice(
                (int) $validated['id_product'],
                (int) $validated['id_voucher'],
            ),
        ]);

        return redirect()->route('partner.product-vouchers.index');
    }

    /**
     * Show the form for editing the specified product voucher.
     */
    public function edit(ProductVoucher $product_voucher): Response
    {
        return Inertia::render('admin/ProductVoucher/Edit', [
            'productVoucher' => $product_voucher->only([
                'id',
                'id_product',
                'id_voucher',
                'qty_min',
                'qty_max',
                'total_price',
            ]),
            'products' => Product::query()
                ->orderBy('name')
                ->get(['id', 'name', 'sales_price']),
            'vouchers' => Voucher::query()
                ->when(
                    Schema::hasColumn('vouchers', 'type_voucher'),
                    fn ($q) => $q->where('type_voucher', 'products'),
                )
                ->orderBy('code')
                ->get(['id', 'code', 'type', 'value']),
        ]);
    }

    /**
     * Update the specified product voucher in storage.
     */
    public function update(UpdateProductVoucherRequest $request, ProductVoucher $product_voucher): RedirectResponse
    {
        $validated = $request->validated();

        $product_voucher->update([
            ...$validated,
            'total_price' => $this->calculateTotalPrice(
                (int) $validated['id_product'],
                (int) $validated['id_voucher'],
            ),
        ]);

        return redirect()->route('partner.product-vouchers.index');
    }

    /**
     * Remove the specified product voucher from storage.
     */
    public function destroy(ProductVoucher $product_voucher): RedirectResponse
    {
        $product_voucher->delete();

        return redirect()->route('partner.product-vouchers.index');
    }

    /**
     * Compute final price from product sales_price minus voucher discount.
     */
    private function calculateTotalPrice(int $productId, int $voucherId): float
    {
        $salesPrice = (float) Product::query()->whereKey($productId)->value('sales_price');
        $voucher = Voucher::query()->whereKey($voucherId)->firstOrFail(['type', 'value']);

        $discount = $voucher->type === 'percent'
            ? $salesPrice * ((float) $voucher->value / 100)
            : (float) $voucher->value;

        return max(0, round($salesPrice - $discount, 2));
    }
}
