<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    /**
     * La route est déjà protégée par le middleware auth.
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
            'shipping_name' => ['required', 'string', 'max:255'],
            'shipping_phone' => ['required', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'shipping_street' => ['required', 'string', 'max:255'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_postal_code' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in([Payment::METHOD_CASH_ON_DELIVERY])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'shipping_name' => 'nom complet',
            'shipping_phone' => 'téléphone',
            'shipping_street' => 'adresse',
            'shipping_city' => 'ville',
            'shipping_postal_code' => 'code postal',
            'notes' => 'instructions de livraison',
            'payment_method' => 'mode de paiement',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'shipping_phone.regex' => 'Le numéro de téléphone doit contenir entre 8 et 20 chiffres.',
            'payment_method.in' => 'Seul le paiement en espèces à la livraison est disponible.',
        ];
    }
}
