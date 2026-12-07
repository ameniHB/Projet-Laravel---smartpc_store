<?php

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Données de livraison valides avec paiement en espèces.
 *
 * @return array<string, string>
 */
function shippingDetails(array $overrides = []): array
{
    return [
        'shipping_name' => 'Awa Diop',
        'shipping_phone' => '20 123 456',
        'shipping_street' => '12 rue de Marseille',
        'shipping_city' => 'Tunis',
        'shipping_postal_code' => '1000',
        'notes' => 'Sonner deux fois',
        'payment_method' => Payment::METHOD_CASH_ON_DELIVERY,
        ...$overrides,
    ];
}

/**
 * Remplit le panier en base d'un utilisateur.
 *
 * @param  array<int, int>  $quantities  [product_id => quantité]
 */
function fillCart(User $user, array $quantities): void
{
    foreach ($quantities as $productId => $quantity) {
        app(CartService::class)->add($user, Product::findOrFail($productId), $quantity);
    }
}

it('redirects guests to the login page before checkout', function () {
    $this->get(route('checkout.create'))->assertRedirect(route('login'));
    $this->post(route('checkout.store'), shippingDetails())->assertRedirect(route('login'));
});

it('sends users with an empty cart back to the cart', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('checkout.create'))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('warning');
});

it('shows the checkout form with cash on delivery as the only payment option', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Souris Razer', 'price' => 80]);
    fillCart($user, [$product->id => 2]);

    $this->actingAs($user)->get(route('checkout.create'))
        ->assertOk()
        ->assertSee('Souris Razer')
        ->assertSee('160,000 DT')
        ->assertSee('Espèces à la livraison')
        ->assertSee('value="'.Payment::METHOD_CASH_ON_DELIVERY.'"', false)
        ->assertDontSee('carte bancaire');
});

it('places an order paid in cash on delivery, reserves the stock and empties the cart', function () {
    $user = User::factory()->create();
    $keyboard = Product::factory()->create(['price' => 100, 'stock' => 5]);
    $mouse = Product::factory()->create(['price' => 30.5, 'stock' => 2]);
    fillCart($user, [$keyboard->id => 2, $mouse->id => 1]);

    $response = $this->actingAs($user)->post(route('checkout.store'), shippingDetails());

    $order = Order::sole();
    $response->assertRedirect(route('orders.show', $order))->assertSessionHas('success');

    expect($order)
        ->user_id->toBe($user->id)
        ->status->toBe(Order::STATUS_PENDING)
        ->total->toBe('230.50')
        ->shipping_city->toBe('Tunis')
        ->num->toStartWith('CMD-');
    expect($order->products()->pluck('order_product.quantity', 'products.id')->all())
        ->toEqual([$keyboard->id => 2, $mouse->id => 1]);
    expect($order->payment)
        ->payment_method->toBe(Payment::METHOD_CASH_ON_DELIVERY)
        ->status->toBe(Payment::STATUS_PENDING)
        ->amount->toBe('230.50');

    expect($keyboard->fresh()->stock)->toBe(3)
        ->and($mouse->fresh()->stock)->toBe(1)
        ->and($user->cart->items()->count())->toBe(0)
        ->and($user->addresses()->where('is_default', true)->value('city'))->toBe('Tunis');
});

it('freezes the unit price at the time of the order', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 100]);
    fillCart($user, [$product->id => 1]);
    $this->actingAs($user)->post(route('checkout.store'), shippingDetails());

    $product->update(['price' => 999]);

    $this->actingAs($user)->get(route('orders.show', Order::sole()))
        ->assertSee('100,000 DT')
        ->assertDontSee('999,000 DT');
});

it('validates the shipping details and the payment method', function (array $overrides, string $field) {
    $user = User::factory()->create();
    fillCart($user, [Product::factory()->create()->id => 1]);

    $this->actingAs($user)->post(route('checkout.store'), shippingDetails($overrides))
        ->assertSessionHasErrors($field);

    expect(Order::count())->toBe(0);
})->with([
    'nom manquant' => [['shipping_name' => ''], 'shipping_name'],
    'téléphone invalide' => [['shipping_phone' => 'abc'], 'shipping_phone'],
    'adresse manquante' => [['shipping_street' => ''], 'shipping_street'],
    'ville manquante' => [['shipping_city' => ''], 'shipping_city'],
    'paiement par carte' => [['payment_method' => 'card'], 'payment_method'],
    'paiement absent' => [['payment_method' => ''], 'payment_method'],
]);

it('refuses the order when a product became unavailable or the stock dropped', function (Closure $breakProduct) {
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);
    fillCart($user, [$product->id => 3]);
    $breakProduct($product);

    $this->actingAs($user)->from(route('checkout.create'))
        ->post(route('checkout.store'), shippingDetails())
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHasErrors('cart');

    expect(Order::count())->toBe(0)
        ->and($user->cart->items()->count())->toBe(1);
})->with([
    'stock insuffisant' => fn (Product $product) => $product->update(['stock' => 2]),
    'produit désactivé' => fn (Product $product) => $product->update(['status' => false]),
]);

describe('customer orders', function () {
    it('lists only the orders of the current user', function () {
        $user = User::factory()->create();
        $mine = Order::factory()->for($user)->create();
        $other = Order::factory()->create();

        $this->actingAs($user)->get(route('orders.index'))
            ->assertOk()
            ->assertSee($mine->num)
            ->assertDontSee($other->num);
    });

    it('hides the orders of other customers', function () {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('orders.show', $order))
            ->assertNotFound();
    });

    it('lets the customer cancel a pending order and restores the stock', function () {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 4]);
        fillCart($user, [$product->id => 3]);
        $this->actingAs($user)->post(route('checkout.store'), shippingDetails());
        $order = Order::sole();

        $this->actingAs($user)->get(route('orders.show', $order))->assertSee('Annuler la commande');

        $this->actingAs($user)->patch(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED)
            ->and($order->payment->fresh()->status)->toBe(Payment::STATUS_CANCELLED)
            ->and($product->fresh()->stock)->toBe(4);
    });

    it('refuses to cancel a confirmed order or another customer order', function () {
        $user = User::factory()->create();
        $confirmed = Order::factory()->for($user)->status(Order::STATUS_CONFIRMED)->create();

        $this->actingAs($user)->get(route('orders.show', $confirmed))->assertDontSee('Annuler la commande');
        $this->actingAs($user)->patch(route('orders.cancel', $confirmed))->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->patch(route('orders.cancel', Order::factory()->create()))
            ->assertNotFound();

        expect($confirmed->fresh()->status)->toBe(Order::STATUS_CONFIRMED);
    });

    it('offers checkout from the cart and links the orders in the user menu', function () {
        $user = User::factory()->create();
        fillCart($user, [Product::factory()->create()->id => 1]);

        $this->actingAs($user)->get(route('cart.index'))
            ->assertSee(route('checkout.create'))
            ->assertSee(route('orders.index'));
    });
});
