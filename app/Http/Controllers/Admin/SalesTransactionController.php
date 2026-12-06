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
        $order->load([
            'user:id,name,email,phone',
            'address.location:id,province,city',
            'shippingMethod:id,name',
            'voucher:id,code',
            'items.product:id,name',
            'payments',
        ]);

        return Inertia::render('admin/salesTransactions/View', [
            'order' => $order,
            'statuses' => self::STATUSES,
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
}
