@extends('layouts.template')
@section('title', 'Assistant IA | SmartPC Store')

@push('head')
    @vite('resources/js/chatbot.js')
    <style>
        .chat-window { min-height: 360px; max-height: 60vh; overflow-y: auto; }
        .chat-bubble { max-width: 85%; white-space: pre-line; }
        .chat-typing span { display: inline-block; width: .45rem; height: .45rem; margin: 0 .1rem; border-radius: 50%; background: currentColor; animation: chat-typing 1s infinite ease-in-out; }
        .chat-typing span:nth-child(2) { animation-delay: .15s; }
        .chat-typing span:nth-child(3) { animation-delay: .3s; }
        @keyframes chat-typing { 0%, 80%, 100% { opacity: .25; } 40% { opacity: 1; } }
        .recommendation-card img, .recommendation-card .recommendation-placeholder { width: 84px; height: 84px; object-fit: cover; }
    </style>
@endpush

@section('content')
<main class="container py-5">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-dark text-white rounded-top-4 py-3">
                    <h1 class="h5 mb-0">Assistant IA SmartPC</h1>
                    <small class="text-white-50">Décrivez votre besoin : budget, usage, RAM, stockage, carte graphique…</small>
                </div>

                <div class="card-body chat-window d-flex flex-column gap-3" id="chat-messages" aria-live="polite">
                    @foreach ($messages as $chatMessage)
                        @include('chatbot.partials.bubble', ['sender' => $chatMessage->sender, 'text' => $chatMessage->message])
                    @endforeach

                    <div id="chat-empty" @class(['text-center text-body-secondary my-auto', 'd-none' => $messages->isNotEmpty()])>
                        <p class="mb-1">Bonjour ! Comment puis-je vous aider ?</p>
                        <p class="small mb-0">Je ne propose que des produits disponibles dans notre catalogue.</p>
                    </div>

                    <div id="chat-typing" class="d-none justify-content-start">
                        <div class="px-3 py-2 rounded-4 bg-body-tertiary text-body-secondary chat-typing" aria-label="L'assistant est en train d'écrire">
                            <span></span><span></span><span></span>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white border-0 p-3">
                    <div class="d-flex flex-wrap gap-2 mb-3" id="chat-suggestions">
                        @foreach ([
                            'PC portable gamer moins de 3000 DT',
                            'Carte graphique RTX pour le montage',
                            'PC portable pour la programmation avec 16 Go de RAM',
                            'SSD 1 To rapide',
                        ] as $suggestion)
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-suggestion="{{ $suggestion }}">{{ $suggestion }}</button>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('chatbot.send') }}" id="chat-form" class="d-flex gap-2" novalidate>
                        @csrf
                        <label for="chat-input" class="visually-hidden">Votre message</label>
                        <input id="chat-input" type="text" name="message" value="{{ old('message') }}"
                            @class(['form-control', 'is-invalid' => $errors->has('message')])
                            placeholder="Votre message…" maxlength="1000" autocomplete="off" required autofocus>
                        <button type="submit" class="btn btn-primary" id="chat-submit">Envoyer</button>
                    </form>
                    <div id="chat-error" @class(['text-danger small mt-2', 'd-none' => ! $errors->has('message')]) role="alert">{{ $errors->first('message') }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <h2 class="h5 mb-3">Produits recommandés</h2>
            <div id="chat-recommendations">
                @forelse ($recommendations as $recommendation)
                    @include('chatbot.partials.recommendation', ['recommendation' => $recommendation])
                @empty
                    <p class="text-body-secondary" id="chat-recommendations-empty">Les recommandations apparaîtront ici après votre premier message.</p>
                @endforelse
            </div>
        </div>
    </div>
</main>
@endsection
