<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cycle de vie des commandes : passage de commande, changement de statut et annulation.
 * Le paiement se fait uniquement en espèces à la livraison.
 */
class OrderService
{
    public function __construct(private readonly CartService $cartService) {}

    /**
     * Transforme le panier de l'utilisateur en commande, réserve le stock et crée le paiement à encaisser.
     *
     * @param  array{shipping_name: string, shipping_phone: string, shipping_street: string, shipping_city: string, shipping_postal_code?: string|null, notes?: string|null}  $shipping
     *
     * @throws ValidationException si le panier est vide ou si un produit n'est plus disponible en quantité suffisante.
     */
    public function placeOrder(User $user, array $shipping): Order
    {
        $quantities = $this->cartService->quantities($user);

        if ($quantities === []) {
            throw ValidationException::withMessages(['cart' => 'Votre panier est vide.']);
        }

        $order = DB::transaction(function () use ($user, $shipping, $quantities): Order {
            $products = Product::query()
                ->whereIn('id', array_keys($quantities))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $problems = [];
            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if ($product === null || ! $product->isPurchasable()) {
                    $problems[] = ($product?->name ?? 'Un produit').' n\'est plus disponible.';
                } elseif ($quantity > $product->stock) {
                    $problems[] = "Stock insuffisant pour {$product->name} : il reste {$product->stock} exemplaire(s).";
                }
            }

            if ($problems !== []) {
                throw ValidationException::withMessages(['cart' => $problems]);
            }

            $total = $products->sum(fn (Product $product): float => (float) $product->price * $quantities[$product->id]);

            $order = Order::create([
                'num' => $this->newOrderNumber(),
                'date' => now()->toDateString(),
                'user_id' => $user->id,
                'status' => Order::STATUS_PENDING,
                'total' => $total,
                'shipping_name' => $shipping['shipping_name'],
                'shipping_phone' => $shipping['shipping_phone'],
                'shipping_street' => $shipping['shipping_street'],
                'shipping_city' => $shipping['shipping_city'],
                'shipping_postal_code' => $shipping['shipping_postal_code'] ?? null,
                'notes' => $shipping['notes'] ?? null,
            ]);

            foreach ($products as $product) {
                $order->products()->attach($product->id, [
                    'quantity' => $quantities[$product->id],
                    'unit_price' => $product->price,
                ]);
                $product->decrement('stock', $quantities[$product->id]);
            }

            $order->payment()->create([
                'reference' => 'PAY-'.$order->num,
                'payment_method' => Payment::METHOD_CASH_ON_DELIVERY,
                'amount' => $total,
                'status' => Payment::STATUS_PENDING,
            ]);

            $user->addresses()->updateOrCreate(
                ['is_default' => true],
                [
                    'street' => $shipping['shipping_street'],
                    'city' => $shipping['shipping_city'],
                    'postal_code' => $shipping['shipping_postal_code'] ?? null,
                    'phone' => $shipping['shipping_phone'],
                ],
            );

            return $order;
        });

        $this->cartService->clear($user);

        return $order;
    }

    /**
     * Fait avancer une commande dans son cycle de vie (back-office).
     * Livrée : le paiement en espèces est encaissé. Annulée : le stock est restitué.
     *
     * @throws ValidationException si la transition n'est pas autorisée.
     */
    public function changeStatus(Order $order, string $status): void
    {
        if (! $order->canTransitionTo($status)) {
            throw ValidationException::withMessages([
                'status' => "Impossible de passer la commande de « {$order->statusLabel()} » à « ".(Order::STATUS_LABELS[$status] ?? $status).' ».',
            ]);
        }

        DB::transaction(function () use ($order, $status): void {
            if ($status === Order::STATUS_CANCELLED) {
                $this->restock($order);
                $order->payment?->update(['status' => Payment::STATUS_CANCELLED]);
            }

            if ($status === Order::STATUS_DELIVERED) {
                $order->payment?->update(['status' => Payment::STATUS_PAID, 'paid_at' => now()]);
            }

            $order->update(['status' => $status]);
        });
    }

    /**
     * Annulation par le client, possible uniquement tant que la commande est en attente.
     *
     * @throws ValidationException
     */
    public function cancelByCustomer(Order $order): void
    {
        if (! $order->isCancellableByCustomer()) {
            throw ValidationException::withMessages(['status' => 'Cette commande ne peut plus être annulée.']);
        }

        $this->changeStatus($order, Order::STATUS_CANCELLED);
    }

    private function restock(Order $order): void
    {
        foreach ($order->products as $product) {
            $product->increment('stock', $product->pivot->quantity);
        }
    }

    private function newOrderNumber(): string
    {
        do {
            $number = 'CMD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::where('num', $number)->exists());

        return $number;
    }
}
