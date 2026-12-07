@extends('layouts.template')
@section('title', 'Commande '.$order->num.' | SmartPC Store')

@section('content')
<main class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="fw-bold mb-1">Commande {{ $order->num }}</h1>
            <p class="text-body-secondary mb-0">Passée le {{ $order->created_at->format('d/m/Y à H:i') }}</p>
        </div>
        <span class="badge fs-6 {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="h5 fw-bold mb-3">Articles</h2>
                @include('orders.partials.lines', ['order' => $order, 'productRoute' => 'catalogue.show'])
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Livraison</h2>
                <address class="mb-0">
                    <strong>{{ $order->shipping_name }}</strong><br>
                    {{ $order->shipping_street }}<br>
                    {{ $order->shipping_postal_code }} {{ $order->shipping_city }}<br>
                    Tél. : {{ $order->shipping_phone }}
                </address>
                @if ($order->notes)
                    <p class="small text-body-secondary mt-2 mb-0">{{ $order->notes }}</p>
                @endif
            </section>

            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Paiement</h2>
                <p class="mb-1">{{ $order->payment?->methodLabel() ?? 'Espèces à la livraison' }}</p>
                <p class="mb-0 small text-body-secondary">{{ $order->payment?->statusLabel() }}</p>
            </section>

            @can('cancel', $order)
                <x-form :action="route('orders.cancel', $order)" method="PATCH" onsubmit="return confirm('Annuler cette commande ?')">
                    <x-button variant="outline-danger" block>Annuler la commande</x-button>
                </x-form>
            @endcan

            <a href="{{ route('orders.index') }}" class="btn btn-link w-100 mt-2">Toutes mes commandes</a>
        </div>
    </div>
</main>
@endsection
