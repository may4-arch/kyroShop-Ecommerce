<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CartItemController extends Controller
{
    /**
     * Display the authenticated user's shopping cart.
     */
    public function index(Request $request): Response
    {
        $relations = [
            'product:id,category_id,name,sales_price,stock,image',
            'product.category:id,name',
        ];

        if (Schema::hasTable('product_vouchers') && Schema::hasTable('vouchers')) {
            $relations[] = 'product.productVouchers.voucher:id,code,type,value';
        }

        $cartItems = CartItem::query()
            ->with($relations)
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'product_id', 'quantity']);

        return Inertia::render('Cart', [
            'cartItems' => $cartItems,
        ]);
    }

    /**
     * Add a product to the cart or increment its quantity.
     *
     * @throws ValidationException
     */
    public function store(StoreCartItemRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $product = Product::query()->findOrFail($validated['product_id']);

        if ($product->stock <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Stok produk sedang habis.',
            ]);
        }

        $existing = CartItem::query()
            ->where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $newQty = min((int) $product->stock, $existing->quantity + (int) $validated['quantity']);
            $existing->update(['quantity' => $newQty]);
        } else {
            CartItem::create([
                'user_id' => $request->user()->id,
                'product_id' => $product->id,
                'quantity' => min((int) $product->stock, (int) $validated['quantity']),
            ]);
        }

        return back()->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    /**
     * Update the quantity of an existing cart item.
     *
     * @throws ValidationException
     */
    public function update(UpdateCartItemRequest $request, CartItem $cart_item): RedirectResponse
    {
        $validated = $request->validated();
        $product = $cart_item->product()->firstOrFail(['id', 'stock']);

        if ($product->stock <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Stok produk sedang habis.',
            ]);
        }

        $cart_item->update([
            'quantity' => min((int) $product->stock, (int) $validated['quantity']),
        ]);

        return back();
    }

    /**
     * Remove an item from the shopping cart.
     */
    public function destroy(Request $request, CartItem $cart_item): RedirectResponse
    {
        abort_unless($cart_item->user_id === $request->user()->id, 403);

        $cart_item->delete();

        return back();
    }
}
