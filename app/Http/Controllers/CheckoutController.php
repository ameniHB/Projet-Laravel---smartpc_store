<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Payment;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderService $orderService,
    ) {}

    /**
     * Formulaire de livraison et récapitulatif avant validation de la commande.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $lines = $this->cartService->lines($request->user());

        if ($lines->isEmpty()) {
            return to_route('cart.index')->with('warning', 'Votre panier est vide.');
        }

        return view('checkout.create', [
            'lines' => $lines,
            'total' => $lines->sum('subtotal'),
            'address' => $request->user()->addresses()->where('is_default', true)->first(),
            'paymentMethods' => Payment::METHOD_LABELS,
        ]);
    }

    /**
     * Valide la commande (paiement en espèces à la livraison).
     */
    public function store(CheckoutRequest $request): RedirectResponse
    {
        $order = $this->orderService->placeOrder($request->user(), $request->safe()->except('payment_method'));

        return to_route('orders.show', $order)
            ->with('success', "Merci ! Votre commande {$order->num} est enregistrée. Vous paierez {$order->formattedTotal()} en espèces à la livraison.");
    }
}
