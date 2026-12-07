@extends('layouts.template')
@section('title', 'Inscription | SmartPC Store')

@section('content')
<x-auth-card title="Créer un compte" subtitle="Rejoignez SmartPC Store en quelques secondes.">
    <x-form :action="route('register.store')">
        <x-input name="name" label="Nom" placeholder="Votre nom" required autofocus autocomplete="name" />
        <x-input name="email" type="email" label="Email" placeholder="vous@exemple.com" required autocomplete="username" />
        <x-input name="password" type="password" label="Mot de passe" required autocomplete="new-password" />
        <x-input name="password_confirmation" type="password" label="Confirmer le mot de passe" required autocomplete="new-password" />

        <x-button block class="mt-2">S'inscrire</x-button>
    </x-form>

    <x-slot:footer>
        Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a>
    </x-slot:footer>
</x-auth-card>
@endsection
