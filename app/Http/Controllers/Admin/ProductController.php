<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $products = Product::with('category')->latest()->paginate(10);

        return view('admin.products.index', compact('products'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $categories = Category::all();

        return view('admin.products.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        // $validated = $request->validate([
        //     'name' => ['required', 'string', 'max:255', Rule::unique('products', 'name')],
        //     'description' => ['nullable', 'string'],
        //     'image' => ['nullable', 'string', 'max:255'],
        //     'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
        //     'stock' => ['sometimes', 'required', 'integer', 'min:0'],
        //     'category_id' => ['required', 'integer', 'exists:categories,id'],
        // ]);

        $data = $request->validated();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        Product::create($data);

        return to_route('admin.product.index')->with('success', 'Le produit a été créé avec succès.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): View
    {
        $product->load('category');

        return view('admin.products.show', compact('product'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product): View
    {
        $categories = Category::all();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        // $validated = $request->validate([
        //     'name' => ['required', 'string', 'max:255', Rule::unique('products', 'name')->ignore($product)],
        //     'description' => ['nullable', 'string'],
        //     'image' => ['nullable', 'string', 'max:255'],
        //     'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
        //     'stock' => ['sometimes', 'required', 'integer', 'min:0'],
        //     'category_id' => ['required', 'integer', 'exists:categories,id'],
        // ]);
        $validated = $request->validated();
        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image); // Delete the old image
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        }
        $product->update($validated);

        return to_route('admin.product.index')->with('success', 'Le produit a été modifié avec succès.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): RedirectResponse
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image); // Delete the old image
        }
        $product->delete();

        return to_route('admin.product.index')->with('success', 'Le produit a été supprimé avec succès.');
    }
}
