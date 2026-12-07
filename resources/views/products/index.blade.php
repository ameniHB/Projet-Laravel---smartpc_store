@extends('layouts.template')
@section('title', 'Nos produits')
@section('content')
<style>
    .products-hero {
        background: linear-gradient(135deg, #212529 0%, #0d3b66 100%);
    }
    .products-hero .eyebrow {
        letter-spacing: .12em;
    }

    .product-card {
        border-radius: 1rem;
        overflow: hidden;
        transition: transform .2s ease, box-shadow .2s ease;
    }
    .product-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 .75rem 1.5rem rgba(0, 0, 0, .12) !important;
    }

    .product-card .product-media {
        position: relative;
        height: 220px;
        overflow: hidden;
        background: var(--bs-secondary-bg);
    }
    .product-card .product-media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .35s ease;
    }
    .product-card:hover .product-media img {
        transform: scale(1.06);
    }
    .product-card .product-media .badge {
        position: absolute;
        top: .75rem;
        left: .75rem;
        z-index: 2;
    }

    .product-card .card-title {
        font-weight: 600;
    }
    .product-card .card-text {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        font-size: .9rem;
    }
    .product-card .product-price {
        color: var(--bs-primary);
        font-weight: 700;
        font-size: 1.35rem;
        line-height: 1;
    }
    .product-card .product-stock {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
    }
    .product-card .product-stock::before {
        content: "";
        width: .5rem;
        height: .5rem;
        border-radius: 50%;
        background: currentColor;
    }

    .products-pagination .pagination {
        justify-content: center;
    }
    .products-pagination .page-link {
        border-radius: .5rem !important;
        margin: 0 .15rem;
    }
</style>

<main class="container py-5">
    <section class="products-hero rounded-4 text-white p-4 p-md-5 mb-4 shadow-sm">
        <p class="eyebrow text-uppercase text-info fw-semibold small mb-2">Notre catalogue</p>
        <h1 class="display-5 fw-bold mb-3">Nos produits</h1>
        <p class="lead text-white-50 mb-3 col-lg-8">
            Découvrez notre sélection de produits informatiques.
        </p>
        <a href="{{ route('chatbot.index') }}" class="btn btn-info text-dark fw-semibold">
            Demander conseil à l'Assistant IA
        </a>
    </section>

    <form method="GET" action="{{ route('catalogue.index') }}" class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-5">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="filter-q" class="form-label small fw-semibold">Recherche</label>
                <input id="filter-q" type="text" name="q" value="{{ $criteria['keyword'] ?? '' }}" class="form-control" placeholder="Ex: PC, RAM, SSD...">
            </div>
            <div class="col-md-2">
                <label for="filter-type" class="form-label small fw-semibold">Type / Catégorie</label>
                <input id="filter-type" type="text" name="type" value="{{ $criteria['product_type'] ?? '' }}" class="form-control" placeholder="laptop, pc...">
            </div>
            <div class="col-md-2">
                <label for="filter-brand" class="form-label small fw-semibold">Marque</label>
                <select id="filter-brand" name="brand" class="form-select">
                    <option value="">Toutes</option>
                    @foreach($brands ?? [] as $brand)
                        <option value="{{ $brand->name }}" @selected(($criteria['brand'] ?? '') === $brand->name)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label for="filter-min" class="form-label small fw-semibold">Min DT</label>
                <input id="filter-min" type="number" step="0.001" name="min_price" value="{{ $criteria['min_price'] ?? '' }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label for="filter-max" class="form-label small fw-semibold">Max DT</label>
                <input id="filter-max" type="number" step="0.001" name="max_price" value="{{ $criteria['max_price'] ?? '' }}" class="form-control">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Filtrer</button>
                <a href="{{ route('catalogue.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    @if ($products->isEmpty())
        <div class="text-center py-5 px-3 border rounded-4 bg-body-tertiary" role="status">
            <svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" fill="currentColor"
                class="text-secondary mb-3" viewBox="0 0 16 16" aria-hidden="true">
                <path d="M8 1a2.5 2.5 0 0 1 2.5 2.5V4h-5v-.5A2.5 2.5 0 0 1 8 1m3.5 3v-.5a3.5 3.5 0 1 0-7 0V4H1v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V4zM2 5h12v9a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z"/>
            </svg>
            <p class="fs-5 mb-1">Aucun produit n'est disponible pour le moment.</p>
            <p class="text-body-secondary mb-0">Revenez bientôt&nbsp;!</p>
        </div>
    @else
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4">
            @foreach ($products as $product)
                <div class="col">
                    <article class="card product-card h-100 shadow-sm border-0">
                        <div class="product-media">
                            <span class="badge rounded-pill text-bg-light shadow-sm">{{ $product->category?->name ?? 'Catalogue' }}</span>

                            @if ($product->image)
                                <a href="{{ route('catalogue.show', $product) }}" class="d-block w-100 h-100">
                                    <img
                                        src="{{ asset('storage/' . $product->image) }}"
                                        alt="{{ $product->name }}"
                                        loading="lazy"
                                    >
                                </a>
                            @else
                                <a href="{{ route('catalogue.show', $product) }}"
                                    class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-secondary text-decoration-none"
                                    role="img" aria-label="Image non disponible">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" fill="currentColor"
                                        viewBox="0 0 16 16" aria-hidden="true">
                                        <path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/>
                                        <path d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1z"/>
                                    </svg>
                                    <span class="small mt-2">Image non disponible</span>
                                </a>
                            @endif
                        </div>

                        <div class="card-body d-flex flex-column p-4">
                            <h2 class="h5 card-title mb-2">
                                <a href="{{ route('catalogue.show', $product) }}" class="text-decoration-none text-reset">
                                    {{ $product->name }}
                                </a>
                            </h2>

                            @if ($product->description)
                                <p class="card-text text-body-secondary mb-0">
                                    {{ $product->description }}
                                </p>
                            @endif

                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <span class="product-price">{{ number_format((float) $product->price, 3, ',', ' ') }} DT</span>
                                <span class="product-stock small fw-medium {{ $product->stock > 0 ? 'text-success' : 'text-secondary' }}">
                                    {{ $product->stock > 0 ? 'En stock' : 'Indisponible' }}
                                </span>
                            </div>

                            <x-add-to-cart :product="$product" class="mt-3" />
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="products-pagination mt-5">
            {{ $products->links() }}
        </div>
    @endif
</main>
@endsection