<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    /**
     * Liste des commandes, filtrable par statut.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $orders = Order::query()
            ->with(['user', 'payment'])
            ->withCount('products')
            ->when(array_key_exists((string) $status, Order::STATUS_LABELS), fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'currentStatus' => $status,
        ]);
    }

    /**
     * Détail d'une commande : client, livraison, lignes, paiement et changement de statut.
     */
    public function show(Order $order): View
    {
        $order->load(['user', 'products', 'payment']);

        return view('admin.orders.show', compact('order'));
    }

    /**
     * Fait avancer la commande dans son cycle de vie.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $this->orderService->changeStatus($order, $request->validated('status'));

        return to_route('admin.order.show', $order)
            ->with('success', "La commande {$order->num} est maintenant « {$order->statusLabel()} ».");
    }
}
