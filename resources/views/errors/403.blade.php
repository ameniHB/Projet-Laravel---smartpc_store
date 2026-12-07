@extends('layouts.template')
@section('title', 'Accès refusé | SmartPC Store')

@section('content')
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6 text-center">
            <p class="display-1 fw-bold text-info mb-0">403</p>
            <h1 class="h3 fw-bold mb-3">Accès refusé</h1>
            <p class="text-body-secondary mb-4">
                Vous n'avez pas les droits nécessaires pour accéder à cette page.
                Si vous pensez qu'il s'agit d'une erreur, contactez un administrateur.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="{{ route('product.index') }}" class="btn btn-primary rounded-pill px-4">Retour à la boutique</a>
                @guest
                    <a href="{{ route('login') }}" class="btn btn-outline-secondary rounded-pill px-4">Se connecter</a>
                @endguest
            </div>
        </div>
    </div>
</main>
@endsection
