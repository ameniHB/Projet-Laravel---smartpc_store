@extends('layouts.template')
@section('title', 'Confirmer le mot de passe | SmartPC Store')

@section('content')
<x-auth-card title="Zone sécurisée" subtitle="Confirmez votre mot de passe pour continuer.">
    <x-form :action="route('password.confirm.store')">
        <x-input name="password" type="password" label="Mot de passe" required autofocus autocomplete="current-password" />
        <x-button block>Confirmer</x-button>
    </x-form>

    <div id="passkey-confirm" class="d-none">
        <div class="text-center text-body-secondary small my-3">ou</div>
        <div id="passkey-error" class="alert alert-danger d-none" role="alert"></div>
        <x-button type="button" variant="outline-dark" block id="passkey-confirm-button">Confirmer avec une clé d'accès</x-button>
    </div>
</x-auth-card>
@endsection

@push('scripts')
    @include('components.passkey-script')
    <script>
        if (window.Passkeys.isSupported()) {
            const errorBox = document.getElementById('passkey-error');
            document.getElementById('passkey-confirm').classList.remove('d-none');

            document.getElementById('passkey-confirm-button').addEventListener('click', async () => {
                errorBox.classList.add('d-none');
                try {
                    const result = await window.Passkeys.verify({
                        options: '{{ route('passkey.confirm-options') }}',
                        submit: '{{ route('passkey.confirm') }}',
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
