<style>
    .site-navbar {
        background: rgba(17, 24, 39, .96);
        backdrop-filter: saturate(180%) blur(8px);
        -webkit-backdrop-filter: saturate(180%) blur(8px);
        border-bottom: 1px solid rgba(255, 255, 255, .08);
    }
    .site-navbar .navbar-brand {
        font-weight: 700;
        letter-spacing: .02em;
        display: flex;
        align-items: center;
        gap: .55rem;
    }
    .site-navbar .brand-logo {
        width: 34px;
        height: 34px;
        border-radius: .6rem;
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, #0dcaf0, #0d6efd);
        color: #fff;
        font-size: 1rem;
        font-weight: 800;
    }
    .site-navbar .nav-link {
        color: rgba(255, 255, 255, .75);
        font-weight: 500;
        padding: .5rem .9rem !important;
        border-radius: .5rem;
        transition: color .15s ease, background-color .15s ease;
    }
    .site-navbar .nav-link:hover,
    .site-navbar .nav-link:focus {
        color: #fff;
        background: rgba(255, 255, 255, .08);
    }
    .site-navbar .btn-contact {
        border-radius: 50rem;
        padding: .45rem 1.2rem;
        font-weight: 600;
    }
    .site-navbar .navbar-toggler {
        border-color: rgba(255, 255, 255, .25);
    }
    @media (max-width: 991.98px) {
        .site-navbar .navbar-collapse {
            padding: 1rem 0 .5rem;
        }
        .site-navbar .btn-contact {
            margin-top: .5rem;
            width: 100%;
        }
    }
</style>

<nav class="navbar navbar-expand-lg navbar-dark site-navbar sticky-top py-3">
    <div class="container">
        <a class="navbar-brand" href="{{ route('product.index') }}">
            <span class="brand-logo">S</span>
            <span>SmartPC <span class="text-info">Store</span></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent"
            aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('product.index') }}">Accueil</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('about') }}">Présentation</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('catalogue.index') }}">Catalogue</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('chatbot.index') }}">Assistant IA</a>
                </li>
            </ul>

            <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2">
                <a class="btn btn-info btn-contact" href="{{ route('contact.create') }}">Contact</a>

                <a class="btn btn-warning btn-contact position-relative" href="{{ route('cart.index') }}" id="header-cart-link">
                    Panier
                    <span class="badge rounded-pill text-bg-dark ms-1" aria-label="{{ $cartItemsCount }} article(s) dans le panier">{{ $cartItemsCount }}</span>
                </a>

                @canany(['product.manage', 'category.manage', 'order.view'])
                    <div class="dropdown">
                        <button class="btn btn-outline-info btn-contact dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">Administration</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @can('product.manage')
                                <li><a class="dropdown-item" href="{{ route('admin.product.index') }}">Produits</a></li>
                            @endcan
                            @can('category.manage')
                                <li><a class="dropdown-item" href="{{ route('admin.category.index') }}">Catégories</a></li>
                            @endcan
                            @can('order.view')
                                <li><a class="dropdown-item" href="{{ route('admin.order.index') }}">Commandes</a></li>
                            @endcan
                        </ul>
                    </div>
                @endcanany

                @auth
                    <div class="dropdown">
                        <button class="btn btn-outline-light btn-contact dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">{{ auth()->user()->name }}</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('account.show') }}">Mon compte</a></li>
                            <li><a class="dropdown-item" href="{{ route('orders.index') }}">Mes commandes</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <x-form :action="route('logout')">
                                    <button type="submit" class="dropdown-item">Se déconnecter</button>
                                </x-form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a class="btn btn-outline-light btn-contact" href="{{ route('login') }}">Connexion</a>
                    <a class="btn btn-light btn-contact" href="{{ route('register') }}">Inscription</a>
                @endauth
            </div>
        </div>
    </div>
</nav>