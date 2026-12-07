<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Administration') - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous">
    </script>
</head>

<body>
    <nav class="navbar navbar-dark bg-dark d-md-none">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">Administration</span>
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar"
                aria-controls="adminSidebar" aria-label="Ouvrir le menu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row min-vh-100">
            <aside class="offcanvas-md offcanvas-start col-md-3 col-lg-2 p-0 bg-dark text-white" tabindex="-1"
                id="adminSidebar" aria-labelledby="adminSidebarLabel">
                <div class="offcanvas-header border-bottom border-secondary d-md-none">
                    <h2 class="offcanvas-title h5" id="adminSidebarLabel">Administration</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"
                        data-bs-target="#adminSidebar" aria-label="Fermer le menu"></button>
                </div>

                <div class="offcanvas-body d-flex flex-column p-3">
                    <span class="d-none d-md-block text-white fs-5 fw-semibold mb-4">Administration</span>
                    <div class="text-uppercase text-secondary small fw-semibold mb-2">Catalogue</div>
                    <nav class="nav nav-pills flex-column gap-2" aria-label="Navigation principale">
                        @can('category.manage')
                        <a href="{{ route('admin.category.index') }}"
                            @class([
                                'nav-link',
                                'text-white',
                                'active' => request()->routeIs('admin.category.*'),
                            ])>
                            Catégories
                        </a>
                        @endcan
                        @can('product.manage')
                        <a href="{{ route('admin.product.index') }}"
                            @class([
                                'nav-link',
                                'text-white',
                                'active' => request()->routeIs('admin.product.*'),
                            ])>
                            Produits
                        </a>
                        @endcan
                        @can('order.view')
                        <a href="{{ route('admin.order.index') }}"
                            @class([
                                'nav-link',
                                'text-white',
                                'active' => request()->routeIs('admin.order.*'),
                            ])>
                            Commandes
                        </a>
                        @endcan
                    </nav>

                    <div class="mt-auto pt-4 border-top border-secondary d-flex flex-column gap-2">
                        <a href="{{ route('product.index') }}" class="link-light small">← Retour à la boutique</a>
                        <span class="small text-secondary">{{ auth()->user()?->name }}</span>
                        <x-form :action="route('logout')">
                            <button type="submit" class="btn btn-sm btn-outline-light w-100">Se déconnecter</button>
                        </x-form>
                    </div>
                </div>
            </aside>

            <main class="col-md-9 col-lg-10 px-3 px-md-4 py-4">
                @if (session('success'))
                    <x-alert id="success-alert" class="mb-4">
                        {{ session('success') }}
                    </x-alert>
                @endif

                @if ($errors->any())
                    <div class="mb-4">
                        @foreach ($errors->all() as $error)
                            <x-alert type="danger" class="mb-2">
                                {{ $error }}
                            </x-alert>
                        @endforeach
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>

</html>
