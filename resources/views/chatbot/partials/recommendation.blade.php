{{-- Carte produit recommandé ; resources/js/chatbot.js génère le même balisage. --}}
<article class="card border-0 shadow-sm rounded-4 mb-3 recommendation-card">
    <div class="card-body d-flex gap-3">
        @if ($recommendation['image_url'])
            <img src="{{ $recommendation['image_url'] }}" alt="{{ $recommendation['name'] }}" class="rounded-3 flex-shrink-0" loading="lazy">
        @else
            <div class="recommendation-placeholder rounded-3 bg-body-tertiary d-flex align-items-center justify-content-center text-secondary small flex-shrink-0">Image</div>
        @endif
        <div class="flex-grow-1">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <h3 class="h6 mb-1">{{ $recommendation['name'] }}</h3>
                <span class="badge text-bg-info" title="Score de compatibilité">{{ number_format($recommendation['score'], 0) }} %</span>
            </div>
            <p class="small text-body-secondary mb-2">{{ $recommendation['reason'] }}</p>
            <div class="fw-semibold mb-2">{{ $recommendation['price_formatted'] }}</div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ $recommendation['url'] }}" class="btn btn-sm btn-outline-primary rounded-pill">Voir le produit</a>
                @if ($recommendation['add_to_cart_url'])
                    <form method="POST" action="{{ $recommendation['add_to_cart_url'] }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary rounded-pill">Ajouter au panier</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</article>
