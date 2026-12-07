@extends('layouts.template')
@section('title', 'Réinitialiser le mot de passe | SmartPC Store')

@section('content')
<x-auth-card title="Nouveau mot de passe" subtitle="Choisissez un nouveau mot de passe pour votre compte.">
    <x-form :action="route('password.update')">
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input name="email" type="email" label="Email" :value="$request->email" required autocomplete="username" />
        <x-input name="password" type="password" label="Nouveau mot de passe" required autofocus autocomplete="new-password" />
        <x-input name="password_confirmation" type="password" label="Confirmer le mot de passe" required autocomplete="new-password" />
        <x-button block>Réinitialiser le mot de passe</x-button>
    </x-form>
</x-auth-card>
@endsection
