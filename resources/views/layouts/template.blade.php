<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SmartPC Store')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous">
    </script>
    @stack('head')
</head>

<body class="bg-body">
    @include('header')

    @foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $flashKey => $flashType)
        @if (session($flashKey))
            <div class="container mt-3">
                <x-alert :type="$flashType" class="alert-dismissible fade show mb-0" role="alert">
                    {{ session($flashKey) }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </x-alert>
            </div>
        @endif
    @endforeach

    @foreach (['quantity', 'cart', 'status'] as $errorKey)
        @if ($errors->has($errorKey))
            <div class="container mt-3">
                <x-alert type="danger" class="mb-0" role="alert">
                    @foreach ($errors->get($errorKey) as $errorMessage)
                        <div>{{ $errorMessage }}</div>
                    @endforeach
                </x-alert>
            </div>
        @endif
    @endforeach

    @yield('content')

    @stack('scripts')
</body>

</html>
