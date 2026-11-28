@extends('layouts.template')
@section('title', 'Page Contact')

@section('content')
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="alert alert-success rounded-4 text-center mb-4" role="status">
                <h1 class="h4 fw-bold mb-1">Message envoyé !</h1>
                <p class="mb-0">Merci, nous vous répondrons rapidement.</p>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4">
                <p class="mb-2"><strong>Nom :</strong> {{ $name }}</p>
                <p class="mb-2"><strong>Email :</strong> {{ $email }}</p>
                <p class="mb-0"><strong>Message :</strong> {{ $comment }}</p>
            </div>
        </div>
    </div>
</main>
@endsection
