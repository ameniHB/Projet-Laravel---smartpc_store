<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $criteria = [
            'keyword' => $request->input('q'),
            'product_type' => $request->input('type'),
            'brand' => $request->input('brand'),
            'min_price' => $request->input('min_price'),
            'max_price' => $request->input('max_price'),
        ];

        $query = Product::query()
            ->with(['category', 'brand', 'specifications', 'images'])
            ->where('status', true);

        if (!empty($criteria['keyword'])) {
            $like = '%' . strtolower(trim((string) $criteria['keyword'])) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$like]);
            });
        }

        if (!empty($criteria['product_type'])) {
            $type = strtolower(trim((string) $criteria['product_type']));
            $query->where(function ($q) use ($type) {
                $q->whereRaw('LOWER(product_type) LIKE ?', ["%{$type}%"])
                    ->orWhereHas('category', fn ($cat) => $cat->whereRaw('LOWER(name) LIKE ?', ["%{$type}%"]));
            });
        }

        if (!empty($criteria['brand'])) {
            $brand = trim((string) $criteria['brand']);
            $query->whereHas('brand', fn ($b) => $b->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($brand) . '%']));
        }

        if ($criteria['min_price'] !== null && $criteria['min_price'] !== '') {
            $query->where('price', '>=', (float) $criteria['min_price']);
        }

        if ($criteria['max_price'] !== null && $criteria['max_price'] !== '') {
            $query->where('price', '<=', (float) $criteria['max_price']);
        }

        $products = $query->latest()->paginate(12)->withQueryString();
        $categories = Category::query()->orderBy('name')->get();
        $brands = Brand::query()->orderBy('name')->get();

        return view('products.index', compact('products', 'categories', 'brands', 'criteria'));
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'brand', 'specifications', 'images', 'reviews.user']);

        return view('products.show', compact('product'));
    }
}