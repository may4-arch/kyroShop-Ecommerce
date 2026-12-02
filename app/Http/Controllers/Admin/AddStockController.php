<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAddStockRequest;
use App\Http\Requests\Admin\UpdateAddStockRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddStockController extends Controller
{
    /**
     * Display a listing of product stock levels.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $products = Product::query()
            ->with('category:id,name')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($status === 'empty', fn ($query) => $query->where('stock', '<=', 0))
            ->when($status === 'low', fn ($query) => $query->whereBetween('stock', [1, 10]))
            ->orderBy('stock')
            ->orderByDesc('id')
            ->paginate(15, ['id', 'category_id', 'name', 'stock'])
            ->withQueryString();

        return Inertia::render('admin/AddStock/Index', [
            'products' => $products,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Show the form for adding stock to a product.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('admin/AddStock/Create', [
            'products' => Product::query()
                ->orderBy('name')
                ->get(['id', 'name', 'stock']),
            'selectedProductId' => $request->query('product_id')
                ? (string) $request->query('product_id')
                : '',
        ]);
    }

    /**
     * Increment the stock of the selected product.
     */
    public function store(StoreAddStockRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Product::query()
            ->whereKey($validated['product_id'])
            ->increment('stock', (int) $validated['quantity']);

        return redirect()->route('partner.add-stock.index');
    }

    /**
     * Show the form for adjusting a product's stock directly.
     */
    public function edit(Product $add_stock): Response
    {
        $add_stock->load('category:id,name');

        return Inertia::render('admin/AddStock/Edit', [
            'product' => [
                'id' => $add_stock->id,
                'name' => $add_stock->name,
                'stock' => $add_stock->stock,
                'category_name' => $add_stock->category?->name ?? '-',
            ],
        ]);
    }

    /**
     * Update the stock of the specified product.
     */
    public function update(UpdateAddStockRequest $request, Product $add_stock): RedirectResponse
    {
        $add_stock->update($request->validated());

        return redirect()->route('partner.add-stock.index');
    }
}
