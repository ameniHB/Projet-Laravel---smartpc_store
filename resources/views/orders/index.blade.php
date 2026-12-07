@extends('layouts.template')
@section('title', 'Mes commandes | SmartPC Store')

@section('content')
<main class="container py-5">
    <h1 class="fw-bold mb-4">Mes commandes</h1>

    @if ($orders->isEmpty())
        <div class="text-center py-5 px-3 border rounded-4 bg-body-tertiary" role="status">
            <p class="fs-5 mb-1">Vous n'avez pas encore passé de commande.</p>
            <a href="{{ route('catalogue.index') }}">Découvrir le catalogue</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Commande</th>
                        <th scope="col">Date</th>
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
                            <td>{{ $order->created_at->format('d/m/Y') }}</td>
                            <td class="text-center">{{ $order->products_count }}</td>
                            <td class="text-end text-nowrap">{{ $order->formattedTotal() }}</td>
                            <td><span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span></td>
                            <td class="text-end"><a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary rounded-pill">Détails</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    @endif
</main>
@endsection
