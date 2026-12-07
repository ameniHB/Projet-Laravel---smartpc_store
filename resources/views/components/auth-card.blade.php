@props(['title', 'subtitle' => null])
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="text-center mb-4">
                <h1 class="fw-bold mb-2">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="text-body-secondary mb-0">{{ $subtitle }}</p>
                @endif
            </div>

            @if (session('status') && ! in_array(session('status'), ['two-factor-authentication-enabled', 'two-factor-authentication-confirmed', 'two-factor-authentication-disabled', 'recovery-codes-generated', 'profile-information-updated', 'password-updated', 'passkey-registered', 'passkey-deleted'], true))
                <x-alert>{{ __(session('status')) }}</x-alert>
            @endif

            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="text-center mt-3 text-body-secondary">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</main>
