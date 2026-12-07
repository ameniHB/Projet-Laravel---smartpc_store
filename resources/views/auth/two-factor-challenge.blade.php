@extends('layouts.template')
@section('title', 'Double authentification | SmartPC Store')

@section('content')
<x-auth-card title="Double authentification">
    <div id="two-factor-challenge" data-recovery="{{ $errors->has('recovery_code') ? '1' : '0' }}">
        <p id="code-help" class="text-body-secondary">Saisissez le code à 6 chiffres généré par votre application d'authentification.</p>
        <p id="recovery-help" class="text-body-secondary d-none">Saisissez l'un de vos codes de récupération d'urgence.</p>

        <x-form :action="route('two-factor.login.store')">
            <div id="code-group">
                <x-input name="code" label="Code" inputmode="numeric" autofocus autocomplete="one-time-code" />
            </div>
            <div id="recovery-group" class="d-none">
                <x-input name="recovery_code" label="Code de récupération" autocomplete="one-time-code" />
            </div>

            <x-button block>Valider</x-button>
        </x-form>

        <button type="button" id="toggle-recovery" class="btn btn-link w-100 mt-3">Utiliser un code de récupération</button>
    </div>
</x-auth-card>
@endsection

@push('scripts')
    <script>
        (() => {
            const root = document.getElementById('two-factor-challenge');
            let recovery = root.dataset.recovery === '1';
            const toggle = document.getElementById('toggle-recovery');

            const render = () => {
                document.getElementById('code-group').classList.toggle('d-none', recovery);
                document.getElementById('code-help').classList.toggle('d-none', recovery);
                document.getElementById('recovery-group').classList.toggle('d-none', !recovery);
                document.getElementById('recovery-help').classList.toggle('d-none', !recovery);
                // Seul le champ visible est soumis (évite d'envoyer un champ vide).
                document.getElementById('code-field').disabled = recovery;
                document.getElementById('recovery_code-field').disabled = !recovery;
                toggle.textContent = recovery ? 'Utiliser un code d\'authentification' : 'Utiliser un code de récupération';
                document.getElementById(recovery ? 'recovery_code-field' : 'code-field').focus();
            };

            toggle.addEventListener('click', () => { recovery = !recovery; render(); });
            render();
        })();
    </script>
@endpush
