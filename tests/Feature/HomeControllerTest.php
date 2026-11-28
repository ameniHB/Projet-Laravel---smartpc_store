<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('displays the available products on the public product pages', function (string $url) {
    $category = Category::create(['name' => 'Claviers']);
    Product::create([
        'name' => 'Clavier mécanique',
        'description' => 'Clavier filaire',
        'price' => '50.00',
        'stock' => 3,
        'category_id' => $category->id,
    ]);

    $this->get($url)
        ->assertOk()
        ->assertSee('Clavier mécanique')
        ->assertSee('Claviers')
        ->assertSee('Clavier filaire')
        ->assertSee('50,00 €')
        ->assertSee('En stock');
})->with([
    'legacy product URL' => '/product',
    'products index URL' => '/products',
]);

it('shows an empty state when no products are available', function () {
    $this->get(route('product.index'))
        ->assertOk()
        ->assertSee("Aucun produit n'est disponible pour le moment.");
});
