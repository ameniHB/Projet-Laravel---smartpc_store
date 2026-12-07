<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('displays the available products on the public product pages', function (string $routeName) {
    $category = Category::create(['name' => 'Claviers']);
    Product::create([
        'name' => 'Clavier mécanique',
        'description' => 'Clavier filaire',
        'price' => '50.00',
        'stock' => 3,
        'category_id' => $category->id,
    ]);

    $this->get(route($routeName))
        ->assertOk()
        ->assertSee('Clavier mécanique')
        ->assertSee('Claviers')
        ->assertSee('Clavier filaire')
        ->assertSee('50,000 DT')
        ->assertSee('En stock');
})->with([
    'vitrine' => 'product.index',
    'catalogue' => 'catalogue.index',
]);

it('shows an empty state when no products are available', function () {
    $this->get(route('product.index'))
        ->assertOk()
        ->assertSee("Aucun produit n'est disponible pour le moment.", false);
});

it('displays a product detail page with its specifications', function (string $routeName) {
    $product = Product::factory()->create(['name' => 'Lenovo LOQ 15', 'price' => 2350]);
    $product->specifications()->create(['specification_name' => 'RAM', 'specification_value' => '16', 'specification_unit' => 'Go']);

    $this->get(route($routeName, $product))
        ->assertOk()
        ->assertSee('Lenovo LOQ 15')
        ->assertSee('2 350,000 DT')
        ->assertSee('16 Go');
})->with(['product.show', 'catalogue.show']);
