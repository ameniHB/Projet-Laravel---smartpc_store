@extends('layouts.template')
@section('title','Page Contact')

@section('content')
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="text-center mb-4">
                <h1 class="fw-bold mb-2">Contactez-nous</h1>
                <p class="text-body-secondary mb-0">Une question ? Envoyez-nous un message, nous vous répondons rapidement.</p>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <form method="post" action="{{route('contact.store')}}">
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nom</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="Votre nom" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="vous@exemple.com" required>
                    </div>
                    <div class="mb-4">
                        <label for="comment" class="form-label fw-semibold">Message</label>
                        <textarea id="comment" name="comment" class="form-control" rows="5" placeholder="Votre message" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 rounded-pill">Envoyer</button>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection
