{{-- Lignes d'une commande avec prix figés au moment de l'achat. Variables : $order, $productRoute (nom de route pour le lien produit). --}}
<div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th scope="col">Produit</th>
                <th scope="col" class="text-end">Prix unitaire</th>
                <th scope="col" class="text-center">Quantité</th>
                <th scope="col" class="text-end">Sous-total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->products as $product)
                <tr>
                    <td><a href="{{ route($productRoute, $product) }}" class="text-decoration-none">{{ $product->name }}</a></td>
                    <td class="text-end text-nowrap">{{ number_format((float) $product->pivot->unit_price, 3, ',', ' ') }} DT</td>
                    <td class="text-center">{{ $product->pivot->quantity }}</td>
                    <td class="text-end text-nowrap">{{ number_format((float) $product->pivot->unit_price * $product->pivot->quantity, 3, ',', ' ') }} DT</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th scope="row" colspan="3" class="text-end">Total</th>
                <td class="text-end fw-bold text-nowrap">{{ $order->formattedTotal() }}</td>
            </tr>
        </tfoot>
    </table>
</div>
