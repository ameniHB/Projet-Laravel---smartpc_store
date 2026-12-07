@extends('layouts.admin')
@section('title', 'Catégorie '.$category->name)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">{{ $category->name }}</h1>
        <p class="text-body-secondary mb-0">{{ $category->description ?: 'Aucune description.' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-primary" href="{{ route('admin.category.edit', $category) }}">Modifier</a>
        <form action="{{ route('admin.category.destroy', $category) }}" method="POST"
            onsubmit="return confirm('Supprimer cette catégorie ? Ses {{ $stats['products'] }} produit(s) seront également supprimés.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger">Supprimer</button>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card text-center h-100"><div class="card-body">
            <div class="fs-3 fw-bold">{{ $stats['products'] }}</div>
            <div class="small text-body-secondary">Produits</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card text-center h-100"><div class="card-body">
            <div class="fs-3 fw-bold text-success">{{ $stats['available'] }}</div>
            <div class="small text-body-secondary">Disponibles à la vente</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card text-center h-100"><div class="card-body">
            <div class="fs-3 fw-bold">{{ $stats['stock'] }}</div>
            <div class="small text-body-secondary">Unités en stock</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card text-center h-100"><div class="card-body">
            <div class="fs-5 fw-bold text-nowrap">{{ number_format($stats['stock_value'], 3, ',', ' ') }} DT</div>
            <div class="small text-body-secondary">Valeur du stock</div>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Produits de la catégorie</span>
        <a class="btn btn-sm btn-success" href="{{ route('admin.product.create') }}">Ajouter un produit</a>
    </div>
    <div class="card-body p-0">
        @if ($products->isEmpty())
            <p class="text-body-secondary p-3 mb-0">Aucun produit dans cette catégorie.</p>
        @else
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Produit</th>
                            <th scope="col">Marque</th>
                            <th scope="col" class="text-end">Prix</th>
                            <th scope="col" class="text-center">Stock</th>
                            <th scope="col">État</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->brand?->name ?? '—' }}</td>
                                <td class="text-end text-nowrap">{{ $product->formattedPrice() }}</td>
                                <td class="text-center">{{ $product->stock }}</td>
                                <td>
                                    @if ($product->isPurchasable())
                                        <span class="badge text-bg-success">En vente</span>
                                    @elseif (! $product->status)
                                        <span class="badge text-bg-secondary">Désactivé</span>
                                    @else
                                        <span class="badge text-bg-warning">Rupture</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.product.show', $product) }}">Voir</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.product.edit', $product) }}">Modifier</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="mt-3">{{ $products->links() }}</div>

<a class="btn btn-secondary mt-3" href="{{ route('admin.category.index') }}">Retour aux catégories</a>
@endsection
