<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    /**
     * Liste des commandes du client connecté.
     */
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()->withCount('products')->latest('id')->paginate(10);

        return view('orders.index', compact('orders'));
    }

    /**
     * Détail d'une commande du client connecté.
     */
    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['products', 'payment']);

        return view('orders.show', compact('order'));
    }

    /**
     * Annulation par le client tant que la commande est en attente.
     */
    public function cancel(Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        $this->orderService->cancelByCustomer($order);

        return to_route('orders.show', $order)->with('success', "La commande {$order->num} a été annulée.");
    }
}
