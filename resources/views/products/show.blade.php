@extends('layouts.template')
@section('title', $product->name . ' — SmartPC Store')
@section('content')
<main class="container py-5">
    <nav aria-label="Fil d'Ariane" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('catalogue.index') }}">Catalogue</a></li>
            @if ($product->category)
                <li class="breadcrumb-item">{{ $product->category->name }}</li>
            @endif
            <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="row g-5">
        <div class="col-md-6">
            @php($imageUrl = $product->imageUrl())
            @if ($imageUrl)
                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="img-fluid rounded-4 shadow-sm w-100" style="object-fit: cover; max-height: 420px;">
            @else
                <div class="rounded-4 bg-body-tertiary d-flex align-items-center justify-content-center text-secondary" style="height: 360px;" role="img" aria-label="Image non disponible">
                    Image non disponible
                </div>
            @endif
        </div>

        <div class="col-md-6">
            <div class="d-flex flex-wrap gap-2 mb-2">
                @if ($product->category)
                    <span class="badge rounded-pill text-bg-light border">{{ $product->category->name }}</span>
                @endif
                @if ($product->brand)
                    <span class="badge rounded-pill text-bg-dark">{{ $product->brand->name }}</span>
                @endif
            </div>

            <h1 class="h2 mb-3">{{ $product->name }}</h1>

            @if ($product->description)
                <p class="text-body-secondary">{{ $product->description }}</p>
            @endif

            <p class="fs-3 fw-bold mb-1">{{ number_format((float) $product->price, 3, ',', ' ') }} DT</p>
            <p class="fw-medium {{ $product->isPurchasable() ? 'text-success' : 'text-secondary' }}">
                {{ $product->isPurchasable() ? 'En stock (' . $product->stock . ')' : 'Indisponible' }}
            </p>

            <x-add-to-cart :product="$product" with-quantity class="mb-3" />

            @if ($product->specifications->isNotEmpty())
                <h2 class="h5 mt-4">Caractéristiques</h2>
                <table class="table table-sm">
                    <tbody>
                        @foreach ($product->specifications as $specification)
                            <tr>
                                <th scope="row" class="fw-medium">{{ $specification->specification_name }}</th>
                                <td>{{ $specification->specification_value }} {{ $specification->specification_unit }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    @if ($product->relationLoaded('reviews') && $product->reviews->isNotEmpty())
        <section class="mt-5">
            <h2 class="h4 mb-3">Avis clients</h2>
            @foreach ($product->reviews as $review)
                <div class="border rounded-3 p-3 mb-2">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $review->user?->name ?? 'Client' }}</strong>
                        <span class="text-warning" aria-label="{{ $review->rating }} sur 5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                    </div>
                    @if ($review->comment)
                        <p class="mb-0 mt-1">{{ $review->comment }}</p>
                    @endif
                </div>
            @endforeach
        </section>
    @endif
</main>
@endsection
