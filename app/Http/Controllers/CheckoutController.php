<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\Voucher;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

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

        $checkoutProductIds = $items
            ->pluck('product.id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $hasProductVouchersTable = Schema::hasTable('product_vouchers');
        $hasTypeVoucherColumn = Schema::hasTable('vouchers') && Schema::hasColumn('vouchers', 'type_voucher');

        $vouchers = Schema::hasTable('vouchers')
            ? Voucher::query()
                ->when($hasProductVouchersTable, function ($query) use ($checkoutProductIds, $hasTypeVoucherColumn): void {
                    $query
                        ->with('productVouchers:id,id_product,id_voucher,qty_min,qty_max')
                        ->where(function ($subQuery) use ($checkoutProductIds, $hasTypeVoucherColumn): void {
                            $subQuery->where(function ($freeQuery) use ($hasTypeVoucherColumn): void {
                                $freeQuery->whereDoesntHave('productVouchers');

                                if ($hasTypeVoucherColumn) {
                                    $freeQuery->where('type_voucher', 'general');
                                }
                            });

                            if ($checkoutProductIds !== []) {
                                $subQuery->orWhereHas(
                                    'productVouchers',
                                    fn ($pvQuery) => $pvQuery->whereIn('id_product', $checkoutProductIds),
                                );
                            }
                        });
                }, function ($query) use ($hasTypeVoucherColumn): void {
                    if ($hasTypeVoucherColumn) {
                        $query->where('type_voucher', 'general');
                    }
                })
                ->where('quota', '>', 0)
                ->orderBy('code')
                ->get(array_values(array_filter([
                    'id',
                    'code',
                    'type',
                    $hasTypeVoucherColumn ? 'type_voucher' : null,
                    'value',
                    'min_order',
                    'quota',
                    'start_date',
                    'end_date',
                ])))
            : collect();

        $isProduction = (bool) config('midtrans.is_production');

        return Inertia::render('Checkout', [
            'mode' => $mode,
            'items' => $items->values(),
            'addresses' => $addresses,
            'locations' => $locations,
            'shippingMethods' => $shippingMethods,
            'vouchers' => $vouchers,
            'midtrans' => [
                'clientKey' => (string) config('midtrans.client_key', ''),
                'snapUrl' => $isProduction
                    ? 'https://app.midtrans.com/snap/snap.js'
                    : 'https://app.sandbox.midtrans.com/snap/snap.js',
            ],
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
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $request->user()->addresses()->create($validated);

        return back();
    }

    /**
     * Create a Midtrans Snap token for the current checkout items without writing unpaid rows to DB.
     */
    public function createSnapToken(Request $request): JsonResponse
    {
        $user = $request->user();
        $hasShippingRows = Schema::hasTable('shipping_methods') && ShippingMethod::query()->exists();

        $validated = $request->validate([
            'address_id' => [
                'required',
                'integer',
                Rule::exists('user_addresses', 'id')->where('user_id', $user->id),
            ],
            'shipping_id' => [
                $hasShippingRows ? 'required' : 'nullable',
                'integer',
                'exists:shipping_methods,id',
            ],
            'voucher_id' => ['nullable', 'integer', 'exists:vouchers,id'],
            'use_insurance' => ['boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.cart_item_id' => ['nullable', 'integer'],
        ]);

        $shippingId = isset($validated['shipping_id'])
            ? (int) $validated['shipping_id']
            : (int) ShippingMethod::query()->firstOrCreate(['name' => 'Standard'])->id;

        $address = $user->addresses()->findOrFail((int) $validated['address_id']);

        $snapshot = $this->buildVerifiedCheckoutSnapshot(
            $validated['items'],
            isset($validated['voucher_id']) ? (int) $validated['voucher_id'] : null,
            (bool) ($validated['use_insurance'] ?? false),
        );

        if ((int) round($snapshot['total']) < 1) {
            throw ValidationException::withMessages([
                'total' => 'Total tagihan minimal Rp1.00 untuk pembayaran Midtrans.',
            ]);
        }

        $orderCode = 'ORD-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5));

        $params = [
            'transaction_details' => [
                'order_id' => $orderCode,
                'gross_amount' => (int) round($snapshot['total']),
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
                'phone' => $address->phone ?: $user->phone,
            ],
        ];

        try {
            $snapToken = $this->midtrans->getSnapToken($params);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Gagal menghubungkan ke Midtrans: '.$e->getMessage(),
            ], 502);
        }

        $request->session()->put("checkout_snap.{$orderCode}", [
            ...$snapshot,
            'order_code' => $orderCode,
            'snap_token' => $snapToken,
            'user_id' => $user->id,
            'address_id' => (int) $address->id,
            'shipping_id' => $shippingId,
        ]);

        return response()->json([
            'order_code' => $orderCode,
            'snap_token' => $snapToken,
        ]);
    }

    /**
     * Persist order, order_items, and payment after Midtrans Snap reports a successful payment.
     */
    public function complete(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:50'],
            'snap_token' => ['required', 'string', 'max:255'],
            'payment_result' => ['required', 'array'],
        ]);

        $orderCode = $validated['order_code'];

        $existingOrder = Order::query()
            ->with('payments')
            ->where('order_code', $orderCode)
            ->where('user_id', $user->id)
            ->first();

        if ($existingOrder) {
            return response()->json([
                'message' => 'Pembayaran berhasil!',
                'order' => [
                    'id' => $existingOrder->id,
                    'order_code' => $existingOrder->order_code,
                    'total' => (float) $existingOrder->total,
                    'payment_type' => $existingOrder->payments->first()?->payment_type ?? 'midtrans',
                ],
            ]);
        }

        $snapshot = $request->session()->get("checkout_snap.{$orderCode}");

        if (
            ! is_array($snapshot)
            || (int) ($snapshot['user_id'] ?? 0) !== (int) $user->id
            || ! hash_equals((string) ($snapshot['snap_token'] ?? ''), $validated['snap_token'])
        ) {
            return response()->json([
                'message' => 'Sesi checkout tidak valid atau sudah kedaluwarsa. Silakan ulangi pembayaran.',
            ], 422);
        }

        $clientPayload = $validated['payment_result'];
        $remoteStatus = $this->midtrans->fetchTransactionStatus($orderCode);
        $mergedPayload = is_array($remoteStatus)
            ? array_merge($clientPayload, $remoteStatus)
            : $clientPayload;

        $transactionStatus = Str::lower((string) ($mergedPayload['transaction_status'] ?? ''));
        $fraudStatus = isset($mergedPayload['fraud_status'])
            ? Str::lower((string) $mergedPayload['fraud_status'])
            : null;

        $isPaid = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus !== 'deny' && $fraudStatus !== 'challenge');

        if (! $isPaid) {
            return response()->json([
                'message' => 'Pembayaran belum terkonfirmasi lunas oleh Midtrans.',
            ], 422);
        }

        $paymentMethod = $this->midtrans->resolvePaymentMethod($mergedPayload);
        $transactionId = isset($mergedPayload['transaction_id'])
            ? Str::limit((string) $mergedPayload['transaction_id'], 100, '')
            : null;

        $order = DB::transaction(function () use (
            $user,
            $snapshot,
            $paymentMethod,
            $transactionId,
            $transactionStatus,
            $fraudStatus,
            $mergedPayload,
        ): Order {
            foreach ($snapshot['items'] as $item) {
                $product = Product::query()->lockForUpdate()->findOrFail((int) $item['product_id']);
                if ($product->stock < (int) $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Stok produk {$product->name} tidak mencukupi.",
                    ]);
                }

                $product->decrement('stock', (int) $item['quantity']);
            }

            if (! empty($snapshot['voucher_id'])) {
                Voucher::query()
                    ->whereKey((int) $snapshot['voucher_id'])
                    ->where('quota', '>', 0)
                    ->decrement('quota');
            }

            $now = now();

            $createdOrder = Order::create([
                'order_code' => $snapshot['order_code'],
                'user_id' => $user->id,
                'address_id' => $snapshot['address_id'],
                'shipping_id' => $snapshot['shipping_id'],
                'voucher_id' => $snapshot['voucher_id'],
                'subtotal' => $snapshot['subtotal'],
                'discount' => $snapshot['discount'],
                'shipping_cost' => $snapshot['shipping_cost'],
                'total' => $snapshot['total'],
                'snap_token' => $snapshot['snap_token'],
                'payment_status' => 'paid',
                'paid_at' => $now,
                'created_at' => $now,
            ]);

            foreach ($snapshot['items'] as $item) {
                OrderItem::create([
                    'order_id' => $createdOrder->id,
                    'product_id' => $item['product_id'],
                    'price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                ]);
            }

            Payment::create([
                'order_id' => $createdOrder->id,
                'transaction_id' => $transactionId,
                'payment_type' => $paymentMethod,
                'gross_amount' => $snapshot['total'],
                'transaction_status' => $transactionStatus,
                'fraud_status' => $fraudStatus,
                'raw_response' => $mergedPayload,
                'created_at' => $now,
            ]);

            if (! empty($snapshot['cart_item_ids']) && Schema::hasTable('cart_items')) {
                CartItem::query()
                    ->where('user_id', $user->id)
                    ->whereIn('id', $snapshot['cart_item_ids'])
                    ->delete();
            }

            return $createdOrder;
        });

        $request->session()->forget("checkout_snap.{$orderCode}");

        return response()->json([
            'message' => 'Pembayaran berhasil!',
            'order' => [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'total' => (float) $order->total,
                'payment_type' => $paymentMethod,
            ],
        ]);
    }

    /**
     * Recalculate item prices, discounts, and totals server-side.
     *
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array{
     *     items: array<int, array{product_id: int, quantity: int, unit_price: float, applied_voucher_id: int|null}>,
     *     cart_item_ids: array<int, int>,
     *     voucher_id: int|null,
     *     subtotal: float,
     *     discount: float,
     *     shipping_cost: float,
     *     total: float
     * }
     */
    private function buildVerifiedCheckoutSnapshot(array $rawItems, ?int $voucherId, bool $useInsurance): array
    {
        $hasProductVouchers = Schema::hasTable('product_vouchers');
        $productIds = array_values(array_unique(array_map(fn (array $row) => (int) $row['product_id'], $rawItems)));

        $products = Product::query()
            ->when($hasProductVouchers, fn ($q) => $q->with('productVouchers'))
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $verifiedItems = [];
        $cartItemIds = [];
        $rawSubtotal = 0.0;
        $subtotalAfterItemPromo = 0.0;

        foreach ($rawItems as $row) {
            $productId = (int) $row['product_id'];
            $quantity = (int) $row['quantity'];
            /** @var Product|null $product */
            $product = $products->get($productId);

            if (! $product || $product->stock < $quantity) {
                throw ValidationException::withMessages([
                    'items' => 'Stok produk tidak mencukupi untuk jumlah yang dipilih.',
                ]);
            }

            $normalPrice = (float) $product->sales_price;
            $unitFinalPrice = $normalPrice;
            $appliedItemVoucherId = null;

            if ($hasProductVouchers && $product->relationLoaded('productVouchers') && $product->productVouchers->isNotEmpty()) {
                $bestPromo = $product->productVouchers->sortBy(fn ($pv) => (float) $pv->total_price)->first();
                if ($bestPromo && $quantity >= (int) $bestPromo->qty_min && $quantity <= (int) $bestPromo->qty_max) {
                    $unitFinalPrice = (float) $bestPromo->total_price;
                    $appliedItemVoucherId = (int) $bestPromo->id_voucher;
                }
            }

            $rawSubtotal += $normalPrice * $quantity;
            $subtotalAfterItemPromo += $unitFinalPrice * $quantity;

            $verifiedItems[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'unit_price' => round($unitFinalPrice, 2),
                'applied_voucher_id' => $appliedItemVoucherId,
            ];

            if (! empty($row['cart_item_id'])) {
                $cartItemIds[] = (int) $row['cart_item_id'];
            }
        }

        $itemDiscount = max(0.0, $rawSubtotal - $subtotalAfterItemPromo);
        $orderVoucherDiscount = 0.0;
        $appliedVoucherId = null;

        if ($voucherId !== null && Schema::hasTable('vouchers')) {
            $voucher = Voucher::query()
                ->when($hasProductVouchers, fn ($q) => $q->with('productVouchers'))
                ->where('quota', '>', 0)
                ->find($voucherId);

            if ($voucher) {
                $rules = $hasProductVouchers && $voucher->relationLoaded('productVouchers')
                    ? $voucher->productVouchers
                    : collect();

                $hasTypeVoucher = Schema::hasColumn('vouchers', 'type_voucher');
                $isProductSpecific = $rules->isNotEmpty()
                    || ($hasTypeVoucher && $voucher->type_voucher === 'products');

                $eligibleItems = array_filter($verifiedItems, function (array $item) use ($voucher, $rules, $isProductSpecific): bool {
                    if (! $isProductSpecific) {
                        return true;
                    }

                    $rule = $rules->firstWhere('id_product', $item['product_id']);
                    if (! $rule) {
                        return false;
                    }

                    if ($item['quantity'] < (int) $rule->qty_min || $item['quantity'] > (int) $rule->qty_max) {
                        return false;
                    }

                    return $item['applied_voucher_id'] !== (int) $voucher->id;
                });

                $eligibleSubtotal = array_reduce(
                    $eligibleItems,
                    fn (float $sum, array $item) => $sum + ($item['unit_price'] * $item['quantity']),
                    0.0,
                );

                if ($eligibleItems !== [] && $eligibleSubtotal >= (float) $voucher->min_order) {
                    $orderVoucherDiscount = $voucher->type === 'percent'
                        ? round($eligibleSubtotal * ((float) $voucher->value / 100), 2)
                        : min($eligibleSubtotal, (float) $voucher->value);
                    $appliedVoucherId = (int) $voucher->id;
                }
            }
        }

        $totalDiscount = round($itemDiscount + $orderVoucherDiscount, 2);
        $shippingCost = $useInsurance ? 500.00 : 0.00;
        $grandTotal = max(0.0, round($rawSubtotal - $totalDiscount + $shippingCost, 2));

        return [
            'items' => $verifiedItems,
            'cart_item_ids' => array_values(array_unique($cartItemIds)),
            'voucher_id' => $appliedVoucherId,
            'subtotal' => round($rawSubtotal, 2),
            'discount' => $totalDiscount,
            'shipping_cost' => $shippingCost,
            'total' => $grandTotal,
        ];
    }
}
