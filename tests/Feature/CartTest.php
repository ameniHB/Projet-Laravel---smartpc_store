<?php

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('guest cart (session)', function () {
    it('adds a product and shows it with the total in DT', function () {
        $product = Product::factory()->create(['name' => 'Souris Razer', 'price' => 80, 'stock' => 5]);

        $this->from(route('catalogue.show', $product))
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect(route('catalogue.show', $product))
            ->assertSessionHas('success')
            ->assertSessionHas(CartService::SESSION_KEY, [$product->id => 2]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Souris Razer')
            ->assertSee('160,000 DT');
    });

    it('accumulates quantities and shows the item count in the header', function () {
        $product = Product::factory()->create(['stock' => 5]);

        $this->post(route('cart.add', $product));
        $this->post(route('cart.add', $product), ['quantity' => 2]);

        $this->get(route('product.index'))
            ->assertSee('3 article(s) dans le panier');
    });

    it('removes a product and does not crash when it is not in the cart', function () {
        $product = Product::factory()->create();
        $other = Product::factory()->create();
        $this->post(route('cart.add', $product));

        $this->delete(route('cart.remove', $other))
            ->assertSessionHas('warning');

        $this->delete(route('cart.remove', $product))
            ->assertSessionHas('success')
            ->assertSessionHas(CartService::SESSION_KEY, []);
    });

    it('clears the cart', function () {
        $this->post(route('cart.add', Product::factory()->create()));

        $this->delete(route('cart.clear'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionMissing(CartService::SESSION_KEY);

        $this->get(route('cart.index'))->assertSee('Votre panier est vide.');
    });
});

describe('cart validation', function () {
    it('rejects an invalid quantity', function (mixed $quantity) {
        $product = Product::factory()->create(['stock' => 5]);

        $this->post(route('cart.add', $product), ['quantity' => $quantity])
            ->assertSessionHasErrors('quantity')
            ->assertSessionMissing(CartService::SESSION_KEY);
    })->with([0, -3, 'abc', 1.5]);

    it('rejects a quantity above the remaining stock, including what is already in the cart', function () {
        $product = Product::factory()->create(['stock' => 3]);

        $this->post(route('cart.add', $product), ['quantity' => 4])->assertSessionHasErrors('quantity');

        $this->post(route('cart.add', $product), ['quantity' => 2])->assertSessionHasNoErrors();
        $this->post(route('cart.add', $product), ['quantity' => 2])->assertSessionHasErrors('quantity');

        expect(session(CartService::SESSION_KEY))->toBe([$product->id => 2]);
    });

    it('refuses inactive or out of stock products', function (Product $product) {
        $this->post(route('cart.add', $product))
            ->assertSessionHasErrors('quantity')
            ->assertSessionMissing(CartService::SESSION_KEY);
    })->with([
        'inactif' => fn () => Product::factory()->inactive()->create(),
        'rupture' => fn () => Product::factory()->outOfStock()->create(),
    ]);

    it('returns 404 for an unknown product', function () {
        $this->post(route('cart.add', 999))->assertNotFound();
    });
});

describe('authenticated cart (database)', function () {
    it('stores the cart of a logged-in user in the database', function () {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100, 'stock' => 5]);

        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->actingAs($user)->post(route('cart.add', $product));

        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 3, 'unit_price' => '100.00']);
        expect($user->cart->items)->toHaveCount(1);

        $this->actingAs($user)->get(route('cart.index'))->assertSee('300,000 DT');
    });

    it('removes and clears items for a logged-in user', function () {
        $user = User::factory()->create();
        [$first, $second] = Product::factory()->count(2)->create();
        $this->actingAs($user)->post(route('cart.add', $first));
        $this->actingAs($user)->post(route('cart.add', $second));

        $this->actingAs($user)->delete(route('cart.remove', $first))->assertSessionHas('success');
        expect(CartItem::pluck('product_id')->all())->toBe([$second->id]);

        $this->actingAs($user)->delete(route('cart.clear'));
        expect(CartItem::count())->toBe(0);
    });

    it('merges the guest cart into the user cart at login, capped by stock', function () {
        $user = User::factory()->create();
        $keyboard = Product::factory()->create(['stock' => 3]);
        $mouse = Product::factory()->create(['stock' => 10]);
        $user->cart()->create()->items()->create(['product_id' => $keyboard->id, 'quantity' => 2, 'unit_price' => $keyboard->price]);

        $this->post(route('cart.add', $keyboard), ['quantity' => 2]);
        $this->post(route('cart.add', $mouse), ['quantity' => 1]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionMissing(CartService::SESSION_KEY);

        expect($user->cart->items()->pluck('quantity', 'product_id')->all())
            ->toEqual([$keyboard->id => 3, $mouse->id => 1]);
    });
});

it('shows the add to cart button only for purchasable products', function () {
    $available = Product::factory()->create(['name' => 'Disponible']);
    $soldOut = Product::factory()->outOfStock()->create(['name' => 'Epuise']);

    $this->get(route('catalogue.show', $available))->assertSee(route('cart.add', $available));
    $this->get(route('catalogue.show', $soldOut))->assertDontSee(route('cart.add', $soldOut));
    $this->get(route('catalogue.index'))
        ->assertSee(route('cart.add', $available))
        ->assertDontSee(route('cart.add', $soldOut));
});
