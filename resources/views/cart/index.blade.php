@extends('layouts.template')
@section('title', 'Mon panier | SmartPC Store')

@section('content')
<main class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="fw-bold mb-0">Mon panier</h1>
        <a href="{{ route('catalogue.index') }}" class="btn btn-outline-secondary rounded-pill">Continuer mes achats</a>
    </div>

    @if ($lines->isEmpty())
        <div class="text-center py-5 px-3 border rounded-4 bg-body-tertiary" role="status">
            <p class="fs-5 mb-1">Votre panier est vide.</p>
            <p class="text-body-secondary mb-0">Parcourez le <a href="{{ route('catalogue.index') }}">catalogue</a> ou demandez conseil à l'<a href="{{ route('chatbot.index') }}">assistant IA</a>.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Produit</th>
                        <th scope="col" class="text-end">Prix unitaire</th>
                        <th scope="col" class="text-center">Quantité</th>
                        <th scope="col" class="text-end">Sous-total</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        <tr>
                            <td>
                                <a href="{{ route('catalogue.show', $line['product']) }}" class="fw-semibold text-decoration-none">{{ $line['product']->name }}</a>
                                @if ($line['product']->category)
                                    <div class="small text-body-secondary">{{ $line['product']->category->name }}</div>
                                @endif
                                @unless ($line['product']->isPurchasable())
                                    <span class="badge text-bg-secondary">Plus disponible</span>
                                @endunless
                            </td>
                            <td class="text-end">{{ number_format((float) $line['product']->price, 3, ',', ' ') }} DT</td>
                            <td class="text-center">{{ $line['quantity'] }}</td>
                            <td class="text-end">{{ number_format($line['subtotal'], 3, ',', ' ') }} DT</td>
                            <td class="text-end">
                                <x-form :action="route('cart.remove', $line['product'])" method="DELETE">
                                    <x-button variant="outline-danger" class="btn-sm">Retirer</x-button>
                                </x-form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row" colspan="3" class="text-end">Total</th>
                        <td class="text-end fs-5 fw-bold">{{ number_format($total, 3, ',', ' ') }} DT</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <x-form :action="route('cart.clear')" method="DELETE">
                <x-button variant="outline-secondary">Vider le panier</x-button>
            </x-form>
            <div class="text-end">
                <a href="{{ route('checkout.create') }}" class="btn btn-success btn-lg rounded-pill px-4">Passer la commande</a>
                <div class="small text-body-secondary mt-1">Paiement en espèces à la livraison @guest · connexion requise @endguest</div>
            </div>
        </div>
    @endif
</main>
@endsection
