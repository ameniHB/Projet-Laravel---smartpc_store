<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows a category with its statistics and products', function () {
    $category = Category::factory()->create(['name' => 'PC Portables', 'description' => 'Ordinateurs portables']);
    Product::factory()->for($category)->create(['name' => 'Lenovo LOQ', 'price' => 2000, 'stock' => 2]);
    Product::factory()->for($category)->outOfStock()->create(['name' => 'ASUS TUF']);
    Product::factory()->create(['name' => 'Hors catégorie']);

    $this->actingAs(userWithRole('manager'))
        ->get(route('admin.category.show', $category))
        ->assertOk()
        ->assertSee('PC Portables')
        ->assertSee('Ordinateurs portables')
        ->assertSee('Lenovo LOQ')
        ->assertSee('ASUS TUF')
        ->assertSee('Rupture')
        ->assertSee('4 000,000 DT')
        ->assertSee(route('admin.category.edit', $category))
        ->assertDontSee('Hors catégorie');
});

it('shows an empty state for a category without products', function () {
    $category = Category::factory()->create();

    $this->actingAs(userWithRole('admin'))
        ->get(route('admin.category.show', $category))
        ->assertOk()
        ->assertSee('Aucun produit dans cette catégorie.');
});

it('forbids the category page to users without category.manage', function () {
    $this->actingAs(userWithRole('support'))
        ->get(route('admin.category.show', Category::factory()->create()))
        ->assertForbidden();
});
