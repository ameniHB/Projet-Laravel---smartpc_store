@extends('layouts.template')
@section('title', 'Mot de passe oublié | SmartPC Store')

@section('content')
<x-auth-card title="Mot de passe oublié" subtitle="Indiquez votre email, nous vous enverrons un lien de réinitialisation.">
    <x-form :action="route('password.email')">
        <x-input name="email" type="email" label="Email" placeholder="vous@exemple.com" required autofocus autocomplete="username" />
        <x-button block>Envoyer le lien</x-button>
    </x-form>

    <x-slot:footer>
        <a href="{{ route('login') }}">Retour à la connexion</a>
    </x-slot:footer>
</x-auth-card>
@endsection
