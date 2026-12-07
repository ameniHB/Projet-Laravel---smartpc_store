<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    /**
     * Affiche le contenu du panier et son total.
     */
    public function index(Request $request): View
    {
        $lines = $this->cartService->lines($request->user());

        return view('cart.index', [
            'lines' => $lines,
            'total' => $lines->sum('subtotal'),
        ]);
    }

    /**
     * Ajoute un produit au panier (quantité et stock validés par AddToCartRequest).
     */
    public function add(AddToCartRequest $request, Product $product): RedirectResponse
    {
        $this->cartService->add($request->user(), $product, $request->requestedQuantity());

        return back()->with('success', "« {$product->name} » a été ajouté à votre panier.");
    }

    /**
     * Retire un produit du panier.
     */
    public function remove(Request $request, Product $product): RedirectResponse
    {
        if (! $this->cartService->remove($request->user(), $product)) {
            return back()->with('warning', "« {$product->name} » n'est pas dans votre panier.");
        }

        return back()->with('success', "« {$product->name} » a été retiré de votre panier.");
    }

    /**
     * Vide le panier.
     */
    public function clear(Request $request): RedirectResponse
    {
        $this->cartService->clear($request->user());

        return to_route('cart.index')->with('success', 'Votre panier a été vidé.');
    }
}
