<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class ProductRecommendationService
{
    public function __construct(private readonly ProductService $productService) {}

    /**
     * Calcule un score de compatibilité sur 100 selon les pondérations prévues
     * (Budget 30%, Processeur 20%, RAM 20%, Stockage 15%, GPU 15%).
     *
     * @param  array<string, mixed>  $criteria
     * @return array<int, array{product: Product, score: float, reason: string}>
     */
    public function recommend(array $criteria, int $limit = 5): array
    {
        $filters = array_filter([
            'product_type' => $criteria['product_type'] ?? null,
            'brand' => $criteria['brand'] ?? null,
            'keyword' => $criteria['keyword'] ?? null,
        ]);
        $hasScoringCriteria = collect(['min_price', 'max_price', 'cpu', 'ram_gb', 'storage_gb', 'gpu', 'usage'])
            ->contains(fn (string $key): bool => ! empty($criteria[$key]));

        $candidates = $this->productService->searchProducts($filters);
        $matchedByFilters = $filters !== [] && $candidates->isNotEmpty();

        if ($candidates->isEmpty()) {
            $candidates = Product::query()
                ->with(['category', 'brand', 'specifications', 'images'])
                ->available()
                ->get();
        }

        $maxAcceptedPrice = ! empty($criteria['max_price']) ? (float) $criteria['max_price'] * 1.15 : null;
        $mustMatchACriterion = ! $matchedByFilters && ($filters !== [] || $hasScoringCriteria);

        /** @var Collection<int, array{product: Product, score: float, reason: string, matched: bool}> $scored */
        $scored = $candidates->map(function (Product $product) use ($criteria): array {
            $score = 0.0;
            $reasons = [];

            // 1. Budget (30%)
            $minPrice = isset($criteria['min_price']) ? (float) $criteria['min_price'] : null;
            $maxPrice = isset($criteria['max_price']) ? (float) $criteria['max_price'] : null;
            $price = (float) $product->price;

            if ($minPrice !== null || $maxPrice !== null) {
                $inMin = $minPrice === null || $price >= $minPrice;
                $inMax = $maxPrice === null || $price <= $maxPrice;
                if ($inMin && $inMax) {
                    $score += 30;
                    $reasons[] = 'dans le budget demandé';
                } elseif ($maxPrice !== null && $price <= $maxPrice * 1.15) {
                    $score += 15;
                    $reasons[] = 'légèrement au-dessus du budget max';
                }
            } else {
                $score += 15;
            }

            // 2. Processeur (20%)
            if (! empty($criteria['cpu'])) {
                if ($this->matchesSpec($product, ['cpu', 'processeur', 'processor'], (string) $criteria['cpu'])) {
                    $score += 20;
                    $reasons[] = 'processeur adapté';
                }
            } else {
                $score += 10;
            }

            // 3. RAM (20%)
            if (! empty($criteria['ram_gb'])) {
                if ($this->matchesSpec($product, ['ram', 'mémoire', 'memoire'], (string) $criteria['ram_gb'])) {
                    $score += 20;
                    $reasons[] = 'RAM correspondante';
                }
            } else {
                $score += 10;
            }

            // 4. Stockage (15%)
            if (! empty($criteria['storage_gb'])) {
                if ($this->matchesSpec($product, ['storage', 'stockage', 'ssd', 'hdd'], (string) $criteria['storage_gb'])) {
                    $score += 15;
                    $reasons[] = 'stockage adapté';
                }
            } else {
                $score += 7.5;
            }

            // 5. Carte graphique / Usage (15%)
            if (! empty($criteria['gpu'])) {
                if ($this->matchesSpec($product, ['gpu', 'carte graphique', 'graphics'], (string) $criteria['gpu'])) {
                    $score += 15;
                    $reasons[] = 'carte graphique adaptée';
                }
            } elseif (! empty($criteria['usage'])) {
                $usage = strtolower((string) $criteria['usage']);
                $haystack = strtolower($product->name.' '.$product->description);
                if (str_contains($haystack, $usage) || ($usage === 'gaming' && str_contains($haystack, 'rtx'))) {
                    $score += 15;
                    $reasons[] = "adapté à l'usage {$criteria['usage']}";
                }
            } else {
                $score += 7.5;
            }

            return [
                'product' => $product,
                'score' => round(min(100, $score), 2),
                'reason' => ! empty($reasons) ? implode(', ', $reasons) : 'produit disponible au catalogue',
                'matched' => ! empty($reasons),
            ];
        });

        return $scored
            // Un produit trop au-dessus du budget maximal n'est jamais proposé.
            ->reject(fn (array $item): bool => $maxAcceptedPrice !== null && (float) $item['product']->price > $maxAcceptedPrice)
            // Sans correspondance de type, marque ou mot-clé, seuls les produits qui satisfont au moins un critère sont gardés.
            ->filter(fn (array $item): bool => ! $mustMatchACriterion || $item['matched'])
            ->map(fn (array $item): array => Arr::except($item, 'matched'))
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $specNames
     */
    private function matchesSpec(Product $product, array $specNames, string $needle): bool
    {
        $needleLower = strtolower(trim($needle));

        foreach ($product->specifications as $spec) {
            $nameMatch = in_array(strtolower(trim($spec->specification_name)), $specNames, true);
            $valLower = strtolower($spec->specification_value.' '.($spec->specification_unit ?? ''));
            if ($nameMatch && str_contains($valLower, $needleLower)) {
                return true;
            }
        }

        return str_contains(strtolower($product->name.' '.$product->description), $needleLower);
    }
}
