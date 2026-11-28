<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('admin product management', function () {
    it('lists products with their categories', function () {
        $category = Category::create(['name' => 'Keyboards']);
        Product::create([
            'name' => 'Mechanical Keyboard',
            'price' => 50,
            'stock' => 3,
            'category_id' => $category->id,
        ]);

        $this->get(route('admin.product.index'))
            ->assertOk()
            ->assertSee('Mechanical Keyboard')
            ->assertSee('Keyboards');
    });

    it('shows the create form with available categories', function () {
        Category::create(['name' => 'Keyboards']);

        $this->get(route('admin.product.create'))
            ->assertOk()
            ->assertSee('Keyboards');
    });

    it('creates a product with valid details', function () {
        $category = Category::create(['name' => 'Keyboards']);

        $this->post(route('admin.product.store'), [
            'name' => 'Mechanical Keyboard',
            'description' => 'A wired keyboard',
            'image' => 'keyboard.png',
            'price' => '50.00',
            'stock' => '3',
            'category_id' => $category->id,
        ])
            ->assertRedirect(route('admin.product.index'))
            ->assertSessionHas('success', 'Product created successfully!');

        $this->assertDatabaseHas('products', [
            'name' => 'Mechanical Keyboard',
            'description' => 'A wired keyboard',
            'image' => 'keyboard.png',
            'price' => '50.00',
            'stock' => 3,
            'category_id' => $category->id,
        ]);
    });

    it('rejects a product without required fields', function () {
        $this->post(route('admin.product.store'), [])
            ->assertSessionHasErrors(['name', 'price', 'category_id']);

        $this->assertDatabaseCount('products', 0);
    });

    it('shows and edits an existing product', function () {
        $category = Category::create(['name' => 'Keyboards']);
        $product = Product::create([
            'name' => 'Mechanical Keyboard',
            'price' => 50,
            'stock' => 3,
            'category_id' => $category->id,
        ]);

        $this->get(route('admin.product.show', $product))
            ->assertOk()
            ->assertSee('Mechanical Keyboard')
            ->assertSee('Keyboards');

        $this->get(route('admin.product.edit', $product))
            ->assertOk()
            ->assertSee('Mechanical Keyboard')
            ->assertSee('Keyboards');
    });

    it('updates a product with valid details', function () {
        $category = Category::create(['name' => 'Keyboards']);
        $product = Product::create([
            'name' => 'Mechanical Keyboard',
            'price' => 50,
            'stock' => 3,
            'category_id' => $category->id,
        ]);

        $this->put(route('admin.product.update', $product), [
            'name' => 'Mechanical Keyboard',
            'description' => 'A gaming keyboard',
            'image' => 'gaming-keyboard.png',
            'price' => '75.00',
            'stock' => '5',
            'category_id' => $category->id,
        ])
            ->assertRedirect(route('admin.product.index'))
            ->assertSessionHas('success', 'Product updated successfully!');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Mechanical Keyboard',
            'description' => 'A gaming keyboard',
            'image' => 'gaming-keyboard.png',
            'price' => '75.00',
            'stock' => 5,
            'category_id' => $category->id,
        ]);
    });

    it('rejects a duplicate product name when updating', function () {
        $category = Category::create(['name' => 'Keyboards']);
        Product::create([
            'name' => 'Mechanical Keyboard',
            'price' => 50,
            'category_id' => $category->id,
        ]);
        $product = Product::create([
            'name' => 'Office Keyboard',
            'price' => 30,
            'category_id' => $category->id,
        ]);

        $this->put(route('admin.product.update', $product), [
            'name' => 'Mechanical Keyboard',
            'price' => '30.00',
            'category_id' => $category->id,
        ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Office Keyboard',
        ]);
    });

    it('deletes a product', function () {
        $category = Category::create(['name' => 'Keyboards']);
        $product = Product::create([
            'name' => 'Mechanical Keyboard',
            'price' => 50,
            'category_id' => $category->id,
        ]);

        $this->delete(route('admin.product.destroy', $product))
            ->assertRedirect(route('admin.product.index'))
            ->assertSessionHas('success', 'Product deleted successfully!');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    });
});
