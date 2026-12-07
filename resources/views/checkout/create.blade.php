@extends('layouts.template')
@section('title', 'Valider ma commande | SmartPC Store')

@section('content')
<main class="container py-5">
    <h1 class="fw-bold mb-4">Valider ma commande</h1>

    <x-form :action="route('checkout.store')" class="row g-4">
        <div class="col-lg-7">
            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Adresse de livraison</h2>
                <x-input name="shipping_name" label="Nom complet" :value="auth()->user()->name" required autocomplete="name" />
                <x-input name="shipping_phone" type="tel" label="Téléphone" :value="$address?->phone" placeholder="Ex. : 20 123 456" required autocomplete="tel" help="Le livreur vous appellera avant de passer." />
                <x-input name="shipping_street" label="Adresse" :value="$address?->street" placeholder="Rue, numéro, immeuble…" required autocomplete="street-address" />
                <div class="row g-3">
                    <div class="col-sm-8">
                        <x-input name="shipping_city" label="Ville" :value="$address?->city" required autocomplete="address-level2" />
                    </div>
                    <div class="col-sm-4">
                        <x-input name="shipping_postal_code" label="Code postal" :value="$address?->postal_code" autocomplete="postal-code" />
                    </div>
                </div>
                <div class="mb-0">
                    <label for="notes-field" class="form-label fw-semibold">Instructions de livraison <span class="text-body-secondary fw-normal">(facultatif)</span></label>
                    <textarea id="notes-field" name="notes" rows="2" maxlength="1000" @class(['form-control', 'is-invalid' => $errors->has('notes')])>{{ old('notes') }}</textarea>
                    @error('notes')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </section>

            <section class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="h5 fw-bold mb-3">Mode de paiement</h2>
                @foreach ($paymentMethods as $method => $label)
                    <div class="form-check border rounded-3 p-3 ps-5">
                        <input class="form-check-input" type="radio" name="payment_method" id="payment-{{ $method }}" value="{{ $method }}" checked>
                        <label class="form-check-label fw-semibold" for="payment-{{ $method }}">{{ $label }}</label>
                        <div class="small text-body-secondary">Vous réglez le montant exact en espèces au livreur à la réception de votre colis. Aucun paiement en ligne n'est demandé.</div>
                    </div>
                @endforeach
                @error('payment_method')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card border-0 shadow-sm rounded-4 p-4 position-sticky" style="top: 6rem">
                <h2 class="h5 fw-bold mb-3">Récapitulatif</h2>
                <ul class="list-unstyled mb-3">
                    @foreach ($lines as $line)
                        <li class="d-flex justify-content-between gap-2 py-2 border-bottom">
                            <span>{{ $line['product']->name }} <span class="text-body-secondary">× {{ $line['quantity'] }}</span></span>
                            <span class="text-nowrap">{{ number_format($line['subtotal'], 3, ',', ' ') }} DT</span>
                        </li>
                    @endforeach
                </ul>
                <div class="d-flex justify-content-between small text-body-secondary mb-1">
                    <span>Livraison</span><span>Gratuite</span>
                </div>
                <div class="d-flex justify-content-between fs-5 fw-bold mb-4">
                    <span>Total à payer à la livraison</span>
                    <span class="text-nowrap">{{ number_format($total, 3, ',', ' ') }} DT</span>
                </div>
                <x-button block>Confirmer la commande</x-button>
                <a href="{{ route('cart.index') }}" class="btn btn-link w-100 mt-2">Modifier mon panier</a>
            </section>
        </div>
    </x-form>
</main>
@endsection
