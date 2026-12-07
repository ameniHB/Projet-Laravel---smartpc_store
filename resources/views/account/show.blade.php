@extends('layouts.template')
@section('title', 'Mon compte | SmartPC Store')

@section('content')
@php
    $statusMessages = [
        'profile-information-updated' => 'Votre profil a été mis à jour.',
        'password-updated' => 'Votre mot de passe a été modifié.',
        'two-factor-authentication-enabled' => 'Finalisez la configuration de la double authentification ci-dessous.',
        'two-factor-authentication-confirmed' => 'La double authentification est activée. Conservez vos codes de récupération.',
        'two-factor-authentication-disabled' => 'La double authentification est désactivée.',
        'recovery-codes-generated' => 'De nouveaux codes de récupération ont été générés.',
        'passkey-registered' => 'Clé d\'accès ajoutée.',
        'passkey-deleted' => 'Clé d\'accès supprimée.',
    ];
@endphp
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="mb-4">
                <h1 class="fw-bold mb-1">Mon compte</h1>
                <p class="text-body-secondary mb-0">Gérez votre profil et la sécurité de votre compte.</p>
            </div>

            @if (isset($statusMessages[session('status')]))
                <x-alert>{{ $statusMessages[session('status')] }}</x-alert>
            @endif

            {{-- Profil --}}
            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h2 class="h5 fw-bold">Informations du profil</h2>
                <x-form :action="route('user-profile-information.update')" method="PUT" class="mt-3">
                    <x-input name="name" bag="updateProfileInformation" label="Nom" :value="$user->name" required autocomplete="name" />
                    <x-input name="email" type="email" bag="updateProfileInformation" label="Email" :value="$user->email" required autocomplete="username" />
                    <x-button>Enregistrer</x-button>
                </x-form>
            </section>

            {{-- Mot de passe --}}
            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h2 class="h5 fw-bold">Mot de passe</h2>
                <x-form :action="route('user-password.update')" method="PUT" class="mt-3">
                    <x-input name="current_password" type="password" bag="updatePassword" label="Mot de passe actuel" required autocomplete="current-password" />
                    <x-input name="password" type="password" bag="updatePassword" label="Nouveau mot de passe" required autocomplete="new-password" />
                    <x-input name="password_confirmation" type="password" bag="updatePassword" label="Confirmer le nouveau mot de passe" required autocomplete="new-password" />
                    <x-button>Modifier le mot de passe</x-button>
                </x-form>
            </section>

            {{-- Double authentification --}}
            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4" id="two-factor">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <h2 class="h5 fw-bold">Double authentification</h2>
                    @if ($isTwoFactorActive)
                        <span class="badge text-bg-success">Activée</span>
                    @elseif ($isTwoFactorPending)
                        <span class="badge text-bg-warning">En attente de confirmation</span>
                    @else
                        <span class="badge text-bg-secondary">Désactivée</span>
                    @endif
                </div>

                @if ($isTwoFactorPending)
                    <p class="text-body-secondary">Scannez ce QR code avec votre application d'authentification (Google Authenticator, Authy…), puis saisissez le code généré.</p>
                    <div class="d-inline-block p-2 bg-white border rounded-3 mb-2" style="max-width: 220px">{!! $qrCodeSvg !!}</div>
                    <p class="small text-body-secondary">Clé de configuration : <code>{{ $setupKey }}</code></p>

                    <x-form :action="route('two-factor.confirm')">
                        <x-input name="code" bag="confirmTwoFactorAuthentication" label="Code de confirmation" inputmode="numeric" required autocomplete="one-time-code" />
                        <x-button>Confirmer</x-button>
                    </x-form>
                @elseif ($isTwoFactorActive)
                    <p class="text-body-secondary">Votre compte est protégé par un second facteur. Conservez ces codes de récupération dans un gestionnaire de mots de passe.</p>
                    <ul class="list-group mb-3" id="recovery-codes">
                        @foreach ($recoveryCodes as $code)
                            <li class="list-group-item font-monospace">{{ $code }}</li>
                        @endforeach
                    </ul>
                    <div class="d-flex flex-wrap gap-2">
                        <x-form :action="route('two-factor.regenerate-recovery-codes')">
                            <x-button variant="outline-secondary">Régénérer les codes</x-button>
                        </x-form>
                        <x-form :action="route('two-factor.disable')" method="DELETE">
                            <x-button variant="danger">Désactiver</x-button>
                        </x-form>
                    </div>
                @else
                    <p class="text-body-secondary">Ajoutez une couche de sécurité en demandant un code temporaire à chaque connexion.</p>
                    <x-form :action="route('two-factor.enable')">
                        <x-button>Activer la double authentification</x-button>
                    </x-form>
                @endif

                @if ($errors->getBag('default')->has('password'))
                    <div class="text-danger small mt-2">{{ $errors->first('password') }}</div>
                @endif
            </section>

            {{-- Clés d'accès --}}
            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4" id="passkeys">
                <h2 class="h5 fw-bold">Clés d'accès</h2>
                <p class="text-body-secondary">Connectez-vous sans mot de passe avec Face ID, Touch ID, Windows Hello ou une clé de sécurité.</p>

                @if ($passkeys->isNotEmpty())
                    <ul class="list-group mb-3">
                        @foreach ($passkeys as $passkey)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $passkey->name }}</div>
                                    <div class="small text-body-secondary">
                                        {{ $passkey->last_used_at ? 'Utilisée '.$passkey->last_used_at->diffForHumans() : 'Jamais utilisée' }}
                                    </div>
                                </div>
                                <x-form :action="route('passkey.destroy', $passkey)" method="DELETE">
                                    <x-button variant="outline-danger" class="btn-sm">Supprimer</x-button>
                                </x-form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div id="passkey-error" class="alert alert-danger d-none" role="alert"></div>
                <div id="passkey-unsupported" class="alert alert-warning d-none">Votre navigateur ne prend pas en charge les clés d'accès.</div>
                <form id="passkey-register-form" class="row g-2 align-items-end">
                    <div class="col-sm">
                        <x-input name="passkey_name" label="Nom de la clé" placeholder="Ex. : MacBook Pro" required />
                    </div>
                    <div class="col-sm-auto mb-3">
                        <x-button>Ajouter une clé d'accès</x-button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</main>
@endsection

@push('scripts')
    @include('components.passkey-script')
    <script>
        const form = document.getElementById('passkey-register-form');
        const errorBox = document.getElementById('passkey-error');

        if (!window.Passkeys.isSupported()) {
            form.classList.add('d-none');
            document.getElementById('passkey-unsupported').classList.remove('d-none');
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            errorBox.classList.add('d-none');
            try {
                await window.Passkeys.register({ name: document.getElementById('passkey_name-field').value });
                window.location.reload();
            } catch (error) {
                errorBox.textContent = error.message;
                errorBox.classList.remove('d-none');
            }
        });
    </script>
@endpush
