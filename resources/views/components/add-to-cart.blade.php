@props(['product', 'withQuantity' => false])
@if ($product->isPurchasable())
    <x-form :action="route('cart.add', $product)" {{ $attributes->class(['d-flex gap-2 align-items-start']) }}>
        @if ($withQuantity)
            <div>
                <label for="quantity-{{ $product->id }}" class="visually-hidden">Quantité</label>
                <input type="number" id="quantity-{{ $product->id }}" name="quantity" value="{{ old('quantity', 1) }}"
                    min="1" max="{{ $product->stock }}" style="width: 5.5rem"
                    @class(['form-control', 'is-invalid' => $errors->has('quantity')])>
            </div>
        @endif
        <x-button class="{{ $withQuantity ? '' : 'btn-sm' }}">Ajouter au panier</x-button>
    </x-form>
@endif
