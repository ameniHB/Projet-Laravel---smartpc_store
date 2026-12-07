@extends('layouts.admin')
@section('title', 'Commande '.$order->num)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Commande {{ $order->num }}</h1>
        <p class="text-body-secondary mb-0">Passée le {{ $order->created_at->format('d/m/Y à H:i') }}</p>
    </div>
    <span class="badge fs-6 {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card mb-4">
            <div class="card-header fw-semibold">Articles</div>
            <div class="card-body">
                @include('orders.partials.lines', ['order' => $order, 'productRoute' => 'admin.product.show'])
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-4">
            <div class="card-header fw-semibold">Client et livraison</div>
            <div class="card-body">
                <p class="mb-2">{{ $order->user?->name ?? 'Compte supprimé' }}@if ($order->user) <span class="text-body-secondary">— {{ $order->user->email }}</span>@endif</p>
                <address class="mb-0">
                    <strong>{{ $order->shipping_name }}</strong><br>
                    {{ $order->shipping_street }}<br>
                    {{ $order->shipping_postal_code }} {{ $order->shipping_city }}<br>
                    Tél. : <a href="tel:{{ str_replace(' ', '', $order->shipping_phone) }}">{{ $order->shipping_phone }}</a>
                </address>
                @if ($order->notes)
                    <p class="small text-body-secondary mt-2 mb-0">Instructions : {{ $order->notes }}</p>
                @endif
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header fw-semibold">Paiement</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5">Mode</dt>
                    <dd class="col-7">{{ $order->payment?->methodLabel() }}</dd>
                    <dt class="col-5">Montant</dt>
                    <dd class="col-7">{{ $order->formattedTotal() }}</dd>
                    <dt class="col-5">État</dt>
                    <dd class="col-7">{{ $order->payment?->statusLabel() }}</dd>
                    @if ($order->payment?->paid_at)
                        <dt class="col-5">Encaissé le</dt>
                        <dd class="col-7">{{ $order->payment->paid_at->format('d/m/Y H:i') }}</dd>
                    @endif
                    <dt class="col-5">Référence</dt>
                    <dd class="col-7 mb-0">{{ $order->payment?->reference }}</dd>
                </dl>
            </div>
        </div>

        @can('order.manage')
            @if ($order->allowedNextStatuses() !== [])
                <div class="card">
                    <div class="card-header fw-semibold">Changer le statut</div>
                    <div class="card-body d-flex flex-wrap gap-2">
                        @foreach ($order->allowedNextStatuses() as $nextStatus)
                            <form method="POST" action="{{ route('admin.order.update-status', $order) }}"
                                @if ($nextStatus === \App\Models\Order::STATUS_CANCELLED) onsubmit="return confirm('Annuler cette commande ? Le stock sera restitué.')" @endif>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $nextStatus }}">
                                <button type="submit" class="btn btn-sm {{ $nextStatus === \App\Models\Order::STATUS_CANCELLED ? 'btn-outline-danger' : 'btn-primary' }}">
                                    {{ $nextStatus === \App\Models\Order::STATUS_DELIVERED ? 'Marquer livrée (espèces encaissées)' : 'Passer à « '.\App\Models\Order::STATUS_LABELS[$nextStatus].' »' }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif
        @endcan
    </div>
</div>

<a class="btn btn-secondary mt-4" href="{{ route('admin.order.index') }}">Retour aux commandes</a>
@endsection
