@extends('layouts.template')
@section('title', 'Connexion | SmartPC Store')

@section('content')
<x-auth-card title="Connexion" subtitle="Accédez à votre compte SmartPC Store.">
    <x-form :action="route('login.store')">
        <x-input name="email" type="email" label="Email" placeholder="vous@exemple.com" required autofocus autocomplete="username webauthn" />
        <x-input name="password" type="password" label="Mot de passe" required autocomplete="current-password webauthn" />

        <div class="d-flex justify-content-between align-items-center mb-3">
            <x-checkbox name="remember" label="Se souvenir de moi" />
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="small">Mot de passe oublié ?</a>
            @endif
        </div>

        <x-button block>Se connecter</x-button>
    </x-form>

    <div id="passkey-login" class="d-none">
        <div class="text-center text-body-secondary small my-3">ou</div>
        <div id="passkey-error" class="alert alert-danger d-none" role="alert"></div>
        <x-button type="button" variant="outline-dark" block id="passkey-login-button">Se connecter avec une clé d'accès</x-button>
    </div>

    <x-slot:footer>
        Pas encore de compte ? <a href="{{ route('register') }}">Créer un compte</a>
    </x-slot:footer>
</x-auth-card>
@endsection

@push('scripts')
    @include('components.passkey-script')
    <script>
        if (window.Passkeys.isSupported()) {
            const wrapper = document.getElementById('passkey-login');
            const errorBox = document.getElementById('passkey-error');
            wrapper.classList.remove('d-none');

            document.getElementById('passkey-login-button').addEventListener('click', async () => {
                errorBox.classList.add('d-none');
                try {
                    const result = await window.Passkeys.verify({
                        options: '{{ route('passkey.login-options') }}',
                        submit: '{{ route('passkey.login') }}',
                        remember: document.getElementById('remember-checkbox').checked,
                    });
                    window.location.href = result.redirect ?? '/';
                } catch (error) {
                    errorBox.textContent = error.message;
                    errorBox.classList.remove('d-none');
                }
            });
        }
    </script>
@endpush
