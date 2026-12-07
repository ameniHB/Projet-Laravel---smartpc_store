@extends('layouts.admin')
@section('title', 'Commandes')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="mb-0">Commandes</h1>
    <form method="GET" action="{{ route('admin.order.index') }}" class="d-flex gap-2">
        <label for="status-filter" class="visually-hidden">Filtrer par statut</label>
        <select id="status-filter" name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Tous les statuts</option>
            @foreach (\App\Models\Order::STATUS_LABELS as $status => $label)
                <option value="{{ $status }}" @selected($currentStatus === $status)>{{ $label }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-outline-secondary">Filtrer</button></noscript>
    </form>
</div>

@if ($orders->isEmpty())
    <p class="text-body-secondary">Aucune commande.</p>
@else
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th scope="col">Commande</th>
                    <th scope="col">Date</th>
                    <th scope="col">Client</th>
                    <th scope="col">Ville</th>
                    <th scope="col" class="text-center">Articles</th>
                    <th scope="col" class="text-end">Total</th>
                    <th scope="col">Statut</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td class="fw-semibold">{{ $order->num }}</td>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $order->user?->name ?? $order->shipping_name }}</td>
                        <td>{{ $order->shipping_city }}</td>
                        <td class="text-center">{{ $order->products_count }}</td>
                        <td class="text-end text-nowrap">{{ $order->formattedTotal() }}</td>
                        <td><span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.order.show', $order) }}">Détails</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endif
@endsection
