<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardPartnerController extends Controller
{
    /**
     * Display the partner admin dashboard.
     */
    public function index(Request $request): Response
    {
        $stats = [
            'products' => Schema::hasTable('products') ? DB::table('products')->count() : 0,
            'categories' => Schema::hasTable('categories') ? DB::table('categories')->count() : 0,
            'orders' => Schema::hasTable('orders') ? DB::table('orders')->count() : 0,
            'customers' => User::query()->where('role', 'customer')->count(),
            'vouchers' => Schema::hasTable('vouchers') ? DB::table('vouchers')->count() : 0,
            'revenue' => Schema::hasTable('orders')
                ? (float) DB::table('orders')->where('payment_status', 'paid')->sum('total')
                : 0.0,
        ];

        $recentOrders = Schema::hasTable('orders')
            ? DB::table('orders')
                ->leftJoin('users', 'orders.user_id', '=', 'users.id')
                ->select(
                    'orders.id',
                    'orders.order_code',
                    'users.name as customer_name',
                    'orders.total',
                    'orders.payment_status',
                    'orders.created_at',
                )
                ->orderByDesc('orders.id')
                ->limit(5)
                ->get()
            : collect();

        return Inertia::render('admin/Partner/DashboardPartner', [
            'admin' => [
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'role' => $request->user()->role,
            ],
            'stats' => $stats,
            'recentOrders' => $recentOrders,
        ]);
    }
}
