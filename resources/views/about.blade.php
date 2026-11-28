@extends('layouts.template')
@section('title', 'Présentation')
@section('content')
<main class="container py-5">
    <section class="rounded-4 text-white p-4 p-md-5 mb-5"
        style="background: linear-gradient(135deg, #111827 0%, #0d3b66 100%);">
        <p class="text-uppercase text-info fw-semibold small mb-2">Qui sommes-nous ?</p>
        <h1 class="fw-bold mb-3">À propos de nous</h1>
        <p class="lead text-white-50 mb-0">
            Votre partenaire pour l'équipement informatique.
        </p>
    </section>

    <section class="row g-4 mb-5">
        <div class="col-lg-8">
            <h2 class="h4 fw-bold mb-3">Notre histoire</h2>
            <p class="text-body-secondary">
                Nous sélectionnons des ordinateurs, composants et accessoires de marques reconnues,
                pour proposer à nos clients le bon produit au juste prix.
            </p>
            <p class="text-body-secondary mb-0">
                Notre équipe reste disponible pour vous conseiller avant et après votre achat.
            </p>
        </div>
    </section>

    <section class="row row-cols-1 row-cols-md-3 g-4 mb-5">
        <div class="col">
            <div class="card h-100 border-0 shadow-sm p-4">
                <h3 class="h5 fw-semibold">Qualité</h3>
                <p class="text-body-secondary mb-0">Des produits fiables, couverts par la garantie constructeur.</p>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 border-0 shadow-sm p-4">
                <h3 class="h5 fw-semibold">Livraison</h3>
                <p class="text-body-secondary mb-0">Vos commandes sont préparées et livrées rapidement.</p>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 border-0 shadow-sm p-4">
                <h3 class="h5 fw-semibold">Conseil</h3>
                <p class="text-body-secondary mb-0">Une équipe à votre écoute pour vous aider à bien choisir.</p>
            </div>
        </div>
    </section>

    <div class="text-center">
        <a href="{{route('product.index')}}" class="btn btn-primary rounded-pill px-4 me-2">Voir nos produits</a>
        <a href="{{route('contact.create')}}" class="btn btn-outline-primary rounded-pill px-4">Nous contacter</a>
    </div>
</main>
@endsection
