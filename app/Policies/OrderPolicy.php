<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    /**
     * Côté boutique, un client ne voit que ses propres commandes (404 sinon, pour ne pas révéler leur existence).
     * Le personnel consulte les commandes depuis le back-office (permission order.view).
     */
    public function view(User $user, Order $order): Response
    {
        return $order->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Seul le client propriétaire peut annuler sa commande, et uniquement tant qu'elle est en attente.
     */
    public function cancel(User $user, Order $order): Response
    {
        if ($order->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $order->isCancellableByCustomer()
            ? Response::allow()
            : Response::deny('Cette commande ne peut plus être annulée.');
    }
}
