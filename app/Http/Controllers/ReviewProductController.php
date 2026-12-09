<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ReviewProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReviewProductController extends Controller
{
    /**
     * Display the permanent product review form for a finished order.
     */
    public function create(Request $request, Order $order): Response
    {
        $this->ensureReviewable($request, $order);

        $order->load([
            'items.product:id,name,image',
            'reviews:id,id_order,id_product,rate,description,created_at',
        ]);

        return Inertia::render('Review/Create', [
            'order' => $order,
        ]);
    }

    /**
     * Store permanent product reviews for items in the finished order.
     *
     * @throws ValidationException
     */
    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->ensureReviewable($request, $order);

        $validated = $request->validate([
            'reviews' => ['required', 'array', 'min:1'],
            'reviews.*.id_product' => ['required', 'integer'],
            'reviews.*.rate' => ['required', 'integer', 'min:1', 'max:5'],
            'reviews.*.description' => ['required', 'string', 'max:2000'],
        ]);

        $orderProductIds = $order->items()->pluck('product_id')->map(fn ($id) => (int) $id)->all();

        foreach ($validated['reviews'] as $row) {
            $productId = (int) $row['id_product'];

            if (! in_array($productId, $orderProductIds, true)) {
                throw ValidationException::withMessages([
                    'reviews' => 'Produk tidak ditemukan dalam pesanan ini.',
                ]);
            }

            // Ulasan bersifat permanen: hanya dibuat sekali, tidak pernah diubah atau dihapus
            ReviewProduct::query()->firstOrCreate(
                [
                    'id_order' => $order->id,
                    'id_product' => $productId,
                ],
                [
                    'rate' => (int) $row['rate'],
                    'description' => trim((string) $row['description']),
                    'created_at' => now(),
                ],
            );
        }

        return redirect()->route('orders.index');
    }

    /**
     * Ensure the order belongs to the customer and has been marked finished.
     */
    private function ensureReviewable(Request $request, Order $order): void
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);
        abort_unless($order->status === 'completed' && $order->finished_at !== null, 403);
    }
}
