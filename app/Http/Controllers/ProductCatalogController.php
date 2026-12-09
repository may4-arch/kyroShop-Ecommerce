<?php

namespace App\Http\Controllers;

use App\Models\CategoriesProduct;
use App\Models\LocationMarket;
use App\Models\Product;
use App\Models\ReviewProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ProductCatalogController extends Controller
{
    /**
     * Display the public storefront home page.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            ...$this->catalogPayload($request),
        ]);
    }

    /**
     * Display the authenticated customer home page (Beranda).
     */
    public function beranda(Request $request): Response
    {
        return Inertia::render('Beranda', $this->catalogPayload($request));
    }

    /**
     * Display the product detail page.
     */
    public function show(Product $product): Response
    {
        $relations = ['category:id,name'];
        if (Schema::hasTable('product_vouchers') && Schema::hasTable('vouchers')) {
            $relations[] = 'productVouchers.voucher:id,code,type,value,min_order,quota,start_date,end_date';
        }

        $product->load($relations);

        if ($this->canCountSoldItems()) {
            $product->loadSum($this->soldCountRelation(), 'quantity');
        }

        $hasReviews = Schema::hasTable('review_products');
        if ($hasReviews) {
            $product->loadAvg('reviews as reviews_avg_rate', 'rate');
            $product->loadCount('reviews');
        }

        $reviews = $hasReviews && Schema::hasTable('orders') && Schema::hasTable('order_items')
            ? ReviewProduct::query()
                ->join('orders', 'review_products.id_order', '=', 'orders.id')
                ->join('users', 'orders.user_id', '=', 'users.id')
                ->leftJoin('order_items', function ($join): void {
                    $join->on('order_items.order_id', '=', 'review_products.id_order')
                        ->on('order_items.product_id', '=', 'review_products.id_product');
                })
                ->where('review_products.id_product', $product->id)
                ->orderByDesc('review_products.id')
                ->get([
                    'review_products.id',
                    'users.name as user_name',
                    'order_items.quantity as quantity',
                    'review_products.rate',
                    'review_products.description',
                ])
            : collect();

        $storePhone = Schema::hasTable('location_market')
            ? (LocationMarket::query()->where('main_branch', true)->value('phone')
                ?? LocationMarket::query()->value('phone'))
            : null;

        return Inertia::render('ProductDetail', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'product' => $product,
            'reviews' => $reviews,
            'storePhone' => $storePhone,
        ]);
    }

    /**
     * Build the shared categories, products, and search payload.
     *
     * @return array<string, mixed>
     */
    private function catalogPayload(Request $request): array
    {
        $categories = Schema::hasTable('categories')
            ? CategoriesProduct::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        $relations = ['category:id,name'];
        if (Schema::hasTable('product_vouchers') && Schema::hasTable('vouchers')) {
            $relations[] = 'productVouchers.voucher:id,code,type,value,end_date';
        }

        $products = Schema::hasTable('products')
            ? Product::query()
                ->with($relations)
                ->when(
                    $this->canCountSoldItems(),
                    fn ($q) => $q->withSum($this->soldCountRelation(), 'quantity'),
                )
                ->when(
                    Schema::hasTable('review_products'),
                    fn ($q) => $q->withAvg('reviews as reviews_avg_rate', 'rate'),
                )
                ->orderByDesc('id')
                ->get(['id', 'category_id', 'name', 'description', 'price', 'sales_price', 'stock', 'image'])
            : collect();

        $mainStoreLocation = Schema::hasTable('location_market')
            ? LocationMarket::query()
                ->with('location:id,city')
                ->where('main_branch', true)
                ->first()
                ?->location?->city
            : null;

        return [
            'categories' => $categories,
            'products' => $products,
            'initialSearch' => trim((string) $request->query('search', '')),
            'mainStoreLocation' => $mainStoreLocation,
        ];
    }

    private function canCountSoldItems(): bool
    {
        return Schema::hasTable('order_items') && Schema::hasTable('orders');
    }

    /**
     * @return array<string, \Closure>
     */
    private function soldCountRelation(): array
    {
        $hasStatusColumn = Schema::hasColumn('orders', 'status');

        return [
            'orderItems as sold_count' => fn ($itemQuery) => $itemQuery->whereHas(
                'order',
                fn ($orderQuery) => $orderQuery
                    ->where('payment_status', 'paid')
                    ->when($hasStatusColumn, fn ($sq) => $sq->where('status', '!=', 'cancelled')),
            ),
        ];
    }
}
