<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AddToCartRequest extends FormRequest
{
    /**
     * Tout visiteur peut remplir un panier.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'quantity' => 'quantité',
        ];
    }

    /**
     * Vérifie que le produit est disponible et que le stock couvre la quantité totale demandée.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Product $product */
                $product = $this->route('product');

                if (! $product->isPurchasable()) {
                    $validator->errors()->add('quantity', "Le produit « {$product->name} » n'est pas disponible à la vente.");

                    return;
                }

                $alreadyInCart = app(CartService::class)->quantityOf($this->user(), $product);

                if ($alreadyInCart + $this->requestedQuantity() > $product->stock) {
                    $validator->errors()->add('quantity', "Stock insuffisant : il reste {$product->stock} exemplaire(s), dont {$alreadyInCart} déjà dans votre panier.");
                }
            },
        ];
    }

    /**
     * Quantité demandée (1 par défaut).
     */
    public function requestedQuantity(): int
    {
        return (int) $this->input('quantity', 1);
    }
}
