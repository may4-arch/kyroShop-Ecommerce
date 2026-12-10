<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SalesTransactionController extends Controller
{
    /**
     * Fulfilment statuses stored in orders.status.
     *
     * @var array<int, string>
     */
    public const STATUSES = ['pending', 'process', 'await', 'shipped', 'cancelled', 'completed'];

    /**
     * Display incoming customer transactions.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $orders = Order::query()
            ->with('user:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('order_code', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15, ['id', 'order_code', 'user_id', 'total', 'payment_status', 'status', 'created_at'])
            ->withQueryString();

        return Inertia::render('admin/salesTransactions/Index', [
            'orders' => $orders,
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => self::STATUSES,
        ]);
    }

    /**
     * Display the detail of a transaction.
     */
    public function show(Order $order): Response
    {
        return Inertia::render('admin/salesTransactions/View', [
            'order' => $this->loadOrderDetail($order),
            'statuses' => self::STATUSES,
        ]);
    }

    /**
     * Display the A4 invoice preview for a paid transaction.
     */
    public function invoice(Order $order): Response
    {
        abort_unless($order->payment_status === 'paid', 403);

        return Inertia::render('admin/salesTransactions/Invoice', [
            'order' => $this->loadOrderDetail($order),
        ]);
    }

    /**
     * Change the fulfilment status of a transaction.
     */
    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        $order->update($validated);

        return back();
    }

    /**
     * Load relations needed for transaction detail and invoice views.
     */
    private function loadOrderDetail(Order $order): Order
    {
        return $order->load([
            'user:id,name,email,phone',
            'address.location:id,province,city',
            'shippingMethod:id,name',
            'voucher:id,code',
            'items.product:id,name',
            'payments',
        ]);
    }
}
