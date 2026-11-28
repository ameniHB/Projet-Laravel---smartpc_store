<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

class ProductService
{
    /**
     * Recherche les produits actifs et disponibles selon des critères structurés.
     *
     * @param  array<string, mixed>  $criteria
     */
    public function searchProducts(array $criteria = []): Collection
    {
        $query = Product::query()
            ->with(['category', 'brand', 'specifications', 'images'])
            ->where('status', true)
            ->where('stock', '>', 0);

        if (!empty($criteria['min_price'])) {
            $query->where('price', '>=', (float) $criteria['min_price']);
        }

        if (!empty($criteria['max_price'])) {
            $query->where('price', '<=', (float) $criteria['max_price']);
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

        if (!empty($criteria['keyword'])) {
            $keyword = trim((string) $criteria['keyword']);
            $query->where(function ($q) use ($keyword) {
                $like = '%' . strtolower($keyword) . '%';
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$like]);
            });
        }

        if (!empty($criteria['ram_gb'])) {
            $ram = (string) $criteria['ram_gb'];
            $query->whereHas('specifications', function ($q) use ($ram) {
                $q->whereRaw('LOWER(specification_name) IN (?, ?, ?)', ['ram', 'mémoire', 'memoire'])
                    ->where('specification_value', 'LIKE', "%{$ram}%");
            });
        }

        if (!empty($criteria['storage_gb'])) {
            $storage = (string) $criteria['storage_gb'];
            $query->whereHas('specifications', function ($q) use ($storage) {
                $q->whereRaw('LOWER(specification_name) IN (?, ?, ?)', ['storage', 'stockage', 'ssd'])
                    ->where('specification_value', 'LIKE', "%{$storage}%");
            });
        }

        return $query->latest()->get();
    }
}