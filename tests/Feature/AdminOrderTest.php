<?php

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Commande en attente d'une ligne, avec son paiement en espèces, le stock du produit étant déjà réservé.
 */
function pendingOrder(int $quantity = 2, int $remainingStock = 3): Order
{
    $product = Product::factory()->create(['price' => 50, 'stock' => $remainingStock]);
    $order = Order::factory()->create(['total' => 50 * $quantity]);
    $order->products()->attach($product->id, ['quantity' => $quantity, 'unit_price' => 50]);
    $order->payment()->create([
        'reference' => 'PAY-'.$order->num,
        'payment_method' => Payment::METHOD_CASH_ON_DELIVERY,
        'amount' => $order->total,
        'status' => Payment::STATUS_PENDING,
    ]);

    return $order;
}

it('lets staff with order.view list and read orders', function (string $role) {
    $order = pendingOrder();

    $this->actingAs(userWithRole($role))->get(route('admin.order.index'))
        ->assertOk()
        ->assertSee($order->num);

    $this->actingAs(userWithRole($role))->get(route('admin.order.show', $order))
        ->assertOk()
        ->assertSee($order->shipping_name)
        ->assertSee('Espèces à la livraison')
        ->assertSee('100,000 DT');
})->with(['admin', 'manager', 'support']);

it('forbids customers from the orders back-office', function () {
    $order = pendingOrder();

    $this->actingAs(userWithRole('customer'))->get(route('admin.order.index'))->assertForbidden();
    $this->actingAs(userWithRole('customer'))->get(route('admin.order.show', $order))->assertForbidden();
});

it('filters orders by status', function () {
    $pending = pendingOrder();
    $delivered = Order::factory()->status(Order::STATUS_DELIVERED)->create();

    $this->actingAs(userWithRole('manager'))
        ->get(route('admin.order.index', ['status' => Order::STATUS_DELIVERED]))
        ->assertSee($delivered->num)
        ->assertDontSee($pending->num);
});

it('lets support read orders but not change their status', function () {
    $order = pendingOrder();

    $this->actingAs(userWithRole('support'))->get(route('admin.order.show', $order))
        ->assertDontSee(route('admin.order.update-status', $order));

    $this->actingAs(userWithRole('support'))
        ->patch(route('admin.order.update-status', $order), ['status' => Order::STATUS_CONFIRMED])
        ->assertForbidden();

    expect($order->fresh()->status)->toBe(Order::STATUS_PENDING);
});

it('moves an order through its lifecycle and records the cash payment on delivery', function () {
    $order = pendingOrder();
    $manager = userWithRole('manager');

    foreach ([Order::STATUS_CONFIRMED, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED] as $status) {
        $this->actingAs($manager)
            ->patch(route('admin.order.update-status', $order), ['status' => $status])
            ->assertRedirect(route('admin.order.show', $order))
            ->assertSessionHas('success');
        expect($order->fresh()->status)->toBe($status);
    }

    expect($order->payment->fresh())
        ->status->toBe(Payment::STATUS_PAID)
        ->paid_at->not->toBeNull();
});

it('restores the stock when staff cancel an order', function () {
    $order = pendingOrder(quantity: 2, remainingStock: 3);

    $this->actingAs(userWithRole('admin'))
        ->patch(route('admin.order.update-status', $order), ['status' => Order::STATUS_CANCELLED]);

    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->products->first()->fresh()->stock)->toBe(5)
        ->and($order->payment->fresh()->status)->toBe(Payment::STATUS_CANCELLED);
});

it('rejects invalid status transitions', function (string $from, string $to) {
    $order = Order::factory()->status($from)->create();

    $this->actingAs(userWithRole('manager'))
        ->patch(route('admin.order.update-status', $order), ['status' => $to])
        ->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe($from);
})->with([
    'en attente → livrée' => [Order::STATUS_PENDING, Order::STATUS_DELIVERED],
    'livrée → annulée' => [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED],
    'annulée → confirmée' => [Order::STATUS_CANCELLED, Order::STATUS_CONFIRMED],
    'statut inconnu' => [Order::STATUS_PENDING, 'refunded'],
]);
