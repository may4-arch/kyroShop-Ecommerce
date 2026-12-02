<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoriesProductRequest;
use App\Http\Requests\Admin\UpdateCategoriesProductRequest;
use App\Models\CategoriesProduct;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CategoriesProductController extends Controller
{
    /**
     * Display a listing of the categories.
     */
    public function index(): Response
    {
        return Inertia::render('admin/Categories/Index', [
            'categories' => CategoriesProduct::query()
                ->orderByDesc('id')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(StoreCategoriesProductRequest $request): RedirectResponse
    {
        CategoriesProduct::create($request->validated());

        return redirect()->route('partner.categories.index');
    }

    /**
     * Show the form for editing the specified category.
     */
    public function edit(CategoriesProduct $category): Response
    {
        return Inertia::render('admin/Categories/Edit', [
            'category' => $category->only(['id', 'name']),
        ]);
    }

    /**
     * Update the specified category in storage.
     */
    public function update(UpdateCategoriesProductRequest $request, CategoriesProduct $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('partner.categories.index');
    }

    /**
     * Remove the specified category from storage.
     */
    public function destroy(CategoriesProduct $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('partner.categories.index');
    }
}
