<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $categories = Category::latest()->paginate(10);

        return view('admin.categories.index', compact('categories'));

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
        return view('admin.categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $request->validate(['name' => 'required|unique:categories,name']);
        $data = $request->all();
        Category::create($data);

        return to_route('admin.category.index')->with('success', 'La catégorie a été créée avec succès.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category): View
    {
        $products = $category->products()->with('brand')->orderBy('name')->paginate(15);

        $stats = [
            'products' => $category->products()->count(),
            'available' => $category->products()->available()->count(),
            'stock' => (int) $category->products()->sum('stock'),
            'stock_value' => (float) $category->products()->selectRaw('COALESCE(SUM(price * stock), 0) as value')->value('value'),
        ];

        return view('admin.categories.show', compact('category', 'products', 'stats'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category)
    {
        //
        return view('admin.categories.edit', compact('category'));

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category)
    {
        //
        $request->validate(['name' => 'required|unique:categories,name,'.$category->id]);
        $data = $request->all();
        $category->update($data);

        return to_route('admin.category.index')->with('success', 'La catégorie a été modifiée avec succès.');

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        //
        $category->delete();

        return to_route('admin.category.index')->with('success', 'La catégorie a été supprimée avec succès.');
    }
}
