{{-- Client WebAuthn minimal pour les routes passkeys de Fortify (sans dépendance npm). --}}
<script>
    window.Passkeys = (() => {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'X-Requested-With': 'XMLHttpRequest',
        };

        const isSupported = () => !!(window.PublicKeyCredential && PublicKeyCredential.parseRequestOptionsFromJSON);

        async function fetchOptions(url) {
            const response = await fetch(url, { headers, credentials: 'same-origin' });
            if (!response.ok) {
                throw new Error('Impossible de récupérer les options de la clé d\'accès.');
            }
            return (await response.json()).options;
        }

        async function submit(url, body) {
            const response = await fetch(url, {
                method: 'POST', headers, credentials: 'same-origin', body: JSON.stringify(body),
            });
            if (response.status === 423) {
                // Confirmation du mot de passe requise avant d'ajouter une clé.
                window.location.href = '{{ route('account.confirm-password') }}';
                return new Promise(() => {});
            }
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const first = data.errors ? Object.values(data.errors)[0][0] : null;
                throw new Error(first || data.message || 'La vérification de la clé d\'accès a échoué.');
            }
            return data;
        }

        async function verify({ options, submit: submitUrl, remember = false }) {
            const publicKey = PublicKeyCredential.parseRequestOptionsFromJSON(await fetchOptions(options));
            const credential = await navigator.credentials.get({ publicKey });
            return submit(submitUrl, { credential: credential.toJSON(), remember });
        }

        async function register({ name }) {
            const publicKey = PublicKeyCredential.parseCreationOptionsFromJSON(await fetchOptions('{{ route('passkey.registration-options') }}'));
            const credential = await navigator.credentials.create({ publicKey });
            return submit('{{ route('passkey.store') }}', { name, credential: credential.toJSON() });
        }

        return { isSupported, verify, register };
    })();
</script>
