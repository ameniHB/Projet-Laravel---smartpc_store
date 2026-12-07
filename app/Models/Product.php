<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'description',
        'product_type',
        'image',
        'price',
        'stock',
        'status',
        'category_id',
        'brand_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'status' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class)->withPivot(['quantity', 'unit_price'])->withTimestamps();
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Indique si le produit peut être commandé (actif et en stock).
     */
    public function isPurchasable(): bool
    {
        return $this->status && $this->stock > 0;
    }

    /**
     * URL de l'image principale (galerie en priorité, sinon champ image), ou null.
     */
    public function imageUrl(): ?string
    {
        $path = $this->images->firstWhere('is_primary', true)?->image_path ?? $this->image;

        return $path ? asset('storage/'.$path) : null;
    }

    /**
     * Prix formaté en dinars tunisiens, ex. « 2 350,000 DT ».
     */
    public function formattedPrice(): string
    {
        return number_format((float) $this->price, 3, ',', ' ').' DT';
    }

    /**
     * Limite la requête aux produits actifs et en stock.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', true)->where('stock', '>', 0);
    }
}
