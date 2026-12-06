<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Display the authenticated customer's order list.
     */
    public function index(Request $request): Response
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get([
                'id',
                'order_code',
                'discount',
                'total',
                'status',
                'finished_at',
                'created_at',
            ]);

        return Inertia::render('orders/Index', [
            'orders' => $orders,
        ]);
    }

    /**
     * Display the detail view of a customer order.
     */
    public function show(Request $request, Order $order): Response
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        $order->load([
            'address.location:id,province,city',
            'shippingMethod:id,name',
            'voucher:id,code',
            'items.product:id,name,image',
            'payments:id,order_id,transaction_id,payment_type,gross_amount,transaction_status',
        ]);

        return Inertia::render('orders/View', [
            'order' => $order,
        ]);
    }

    /**
     * Display the invoice preview for a paid customer order.
     */
    public function invoice(Request $request, Order $order): Response
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);
        abort_unless($order->payment_status === 'paid', 403);

        $order->load([
            'user:id,name,email,phone',
            'address.location:id,province,city',
            'shippingMethod:id,name',
            'voucher:id,code',
            'items.product:id,name',
            'payments:id,order_id,transaction_id,payment_type,gross_amount,transaction_status',
        ]);

        return Inertia::render('orders/Invoice', [
            'order' => $order,
        ]);
    }

    /**
     * Mark a completed order as finished by the customer so it switches to Buy Again.
     */
    public function finish(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        if ($order->status === 'completed' && ! $order->finished_at) {
            $order->update(['finished_at' => now()]);
        }

        return back();
    }

    /**
     * Add order items back into the customer's cart and redirect to cart.
     */
    public function buyAgain(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        $order->load('items.product:id,stock');

        foreach ($order->items as $item) {
            if (! $item->product || $item->product->stock <= 0) {
                continue;
            }

            $existing = CartItem::query()
                ->where('user_id', $request->user()->id)
                ->where('product_id', $item->product_id)
                ->first();

            if ($existing) {
                $existing->update([
                    'quantity' => min((int) $item->product->stock, $existing->quantity + (int) $item->quantity),
                ]);
            } else {
                CartItem::create([
                    'user_id' => $request->user()->id,
                    'product_id' => $item->product_id,
                    'quantity' => min((int) $item->product->stock, (int) $item->quantity),
                ]);
            }
        }

        return redirect()->route('cart.index');
    }
}
