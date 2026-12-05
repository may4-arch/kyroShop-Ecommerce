<?php

namespace App\Http\Controllers;

use App\Models\CategoriesProduct;
use App\Models\Product;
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

        return Inertia::render('ProductDetail', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'product' => $product,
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
                ->orderByDesc('id')
                ->get(['id', 'category_id', 'name', 'description', 'price', 'sales_price', 'stock', 'image'])
            : collect();

        return [
            'categories' => $categories,
            'products' => $products,
            'initialSearch' => trim((string) $request->query('search', '')),
        ];
    }
}
