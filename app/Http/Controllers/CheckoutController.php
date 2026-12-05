<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Location;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    /**
     * Display the checkout detail page (from ProductDetail or Cart).
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        $productRelations = ['category:id,name'];
        if (Schema::hasTable('product_vouchers') && Schema::hasTable('vouchers')) {
            $productRelations[] = 'productVouchers.voucher:id,code,type,value,end_date';
        }

        $items = collect();
        $mode = 'cart';

        if ($request->filled('product_id')) {
            $mode = 'direct';
            $product = Product::query()
                ->with($productRelations)
                ->findOrFail((int) $request->query('product_id'));

            $requestedQty = max(1, (int) $request->query('quantity', 1));
            $quantity = $product->stock > 0 ? min((int) $product->stock, $requestedQty) : 1;

            $items->push([
                'key' => 'product_'.$product->id,
                'cart_item_id' => null,
                'product' => $product,
                'quantity' => $quantity,
            ]);
        } else {
            $cartQuery = CartItem::query()
                ->with(array_map(fn (string $rel) => 'product.'.$rel, $productRelations))
                ->with('product:id,category_id,name,sales_price,stock,image')
                ->where('user_id', $user->id)
                ->orderByDesc('id');

            $selectedIds = array_values(array_filter(
                array_map('intval', (array) $request->query('cart_item_ids', [])),
                fn (int $id) => $id > 0,
            ));

            if ($selectedIds !== []) {
                $cartQuery->whereIn('id', $selectedIds);
            }

            $cartItems = $cartQuery->get(['id', 'user_id', 'product_id', 'quantity']);

            foreach ($cartItems as $cartItem) {
                if (! $cartItem->product) {
                    continue;
                }

                $items->push([
                    'key' => 'cart_'.$cartItem->id,
                    'cart_item_id' => $cartItem->id,
                    'product' => $cartItem->product,
                    'quantity' => $cartItem->quantity,
                ]);
            }
        }

        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $addresses = Schema::hasTable('user_addresses')
            ? $user->addresses()->with('location:id,province,city')->orderByDesc('id')->get()
            : collect();

        $locations = Schema::hasTable('locations')
            ? Location::query()->orderBy('province')->orderBy('city')->get(['id', 'province', 'city'])
            : collect();

        $shippingMethods = Schema::hasTable('shipping_methods')
            ? ShippingMethod::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        $vouchers = Schema::hasTable('vouchers')
            ? Voucher::query()
                ->when(
                    Schema::hasColumn('vouchers', 'type_voucher'),
                    fn ($q) => $q->where('type_voucher', 'general'),
                )
                ->where('quota', '>', 0)
                ->orderBy('code')
                ->get(['id', 'code', 'type', 'value', 'min_order', 'quota', 'start_date', 'end_date'])
            : collect();

        return Inertia::render('Checkout', [
            'mode' => $mode,
            'items' => $items->values(),
            'addresses' => $addresses,
            'locations' => $locations,
            'shippingMethods' => $shippingMethods,
            'vouchers' => $vouchers,
        ]);
    }

    /**
     * Store a new shipping address for the authenticated user during checkout.
     */
    public function storeAddress(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'address' => ['required', 'string'],
            'postal_code' => ['nullable', 'string', 'max:10'],
        ]);

        $request->user()->addresses()->create($validated);

        return back();
    }
}
