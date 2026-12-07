<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Panier de la boutique : en session pour les invités, en base (Cart / CartItem) pour les utilisateurs connectés.
 */
class CartService
{
    /**
     * Clé de session du panier invité : [product_id => quantité].
     */
    public const string SESSION_KEY = 'cart';

    public function __construct(private readonly Session $session) {}

    /**
     * Lignes du panier avec leur produit, quantité et sous-total.
     *
     * @return Collection<int, array{product: Product, quantity: int, subtotal: float}>
     */
    public function lines(?User $user): Collection
    {
        $quantities = $this->quantities($user);

        if ($quantities === []) {
            return collect();
        }

        return Product::query()
            ->with('category')
            ->whereIn('id', array_keys($quantities))
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'product' => $product,
                'quantity' => $quantities[$product->id],
                'subtotal' => (float) $product->price * $quantities[$product->id],
            ]);
    }

    /**
     * Quantités par produit : [product_id => quantité].
     *
     * @return array<int, int>
     */
    public function quantities(?User $user): array
    {
        if ($user === null) {
            return $this->session->get(self::SESSION_KEY, []);
        }

        $cart = $user->cart()->first();

        return $cart === null ? [] : $cart->items()->pluck('quantity', 'product_id')->all();
    }

    /**
     * Quantité déjà présente dans le panier pour un produit.
     */
    public function quantityOf(?User $user, Product $product): int
    {
        return $this->quantities($user)[$product->id] ?? 0;
    }

    /**
     * Nombre total d'articles (somme des quantités), affiché dans le header.
     */
    public function count(?User $user): int
    {
        return array_sum($this->quantities($user));
    }

    /**
     * Ajoute une quantité d'un produit. Les contrôles de disponibilité et de stock sont faits par l'appelant.
     */
    public function add(?User $user, Product $product, int $quantity): void
    {
        $newQuantity = $this->quantityOf($user, $product) + $quantity;

        if ($user === null) {
            $cart = $this->session->get(self::SESSION_KEY, []);
            $cart[$product->id] = $newQuantity;
            $this->session->put(self::SESSION_KEY, $cart);

            return;
        }

        $this->userCart($user)->items()->updateOrCreate(
            ['product_id' => $product->id],
            ['quantity' => $newQuantity, 'unit_price' => $product->price],
        );
    }

    /**
     * Retire un produit du panier. Renvoie false si le produit n'y figurait pas.
     */
    public function remove(?User $user, Product $product): bool
    {
        if ($user === null) {
            $cart = $this->session->get(self::SESSION_KEY, []);

            if (! array_key_exists($product->id, $cart)) {
                return false;
            }

            unset($cart[$product->id]);
            $this->session->put(self::SESSION_KEY, $cart);

            return true;
        }

        $cart = $user->cart()->first();

        return $cart !== null && $cart->items()->where('product_id', $product->id)->delete() > 0;
    }

    /**
     * Vide entièrement le panier.
     */
    public function clear(?User $user): void
    {
        if ($user === null) {
            $this->session->forget(self::SESSION_KEY);

            return;
        }

        $user->cart()->first()?->items()->delete();
    }

    /**
     * Fusionne le panier invité (session) dans le panier en base de l'utilisateur qui vient de se connecter.
     * Les produits indisponibles sont ignorés et les quantités plafonnées au stock.
     */
    public function mergeGuestCartInto(User $user): void
    {
        $guestCart = $this->session->get(self::SESSION_KEY, []);

        if ($guestCart === []) {
            return;
        }

        $products = Product::query()->available()->whereIn('id', array_keys($guestCart))->get();

        foreach ($products as $product) {
            $mergedQuantity = min($product->stock, $this->quantityOf($user, $product) + $guestCart[$product->id]);

            $this->userCart($user)->items()->updateOrCreate(
                ['product_id' => $product->id],
                ['quantity' => $mergedQuantity, 'unit_price' => $product->price],
            );
        }

        $this->session->forget(self::SESSION_KEY);
    }

    private function userCart(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }
}
