<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdvertisementGenerateDescriptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:100'],
            'type' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'business_type' => ['nullable', 'string'],
            'property_type' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:60'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'area' => ['nullable', 'numeric', 'min:0'],
            'rooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'parking' => ['nullable', 'integer', 'min:0'],
            'neighborhood' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:200'],
            'amenities' => ['nullable', 'array', 'max:30'],
            'amenities.*' => ['string', 'max:100'],
            'features' => ['nullable', 'array', 'max:30'],
            'features.*' => ['string', 'max:100'],
            'highlights' => ['nullable', 'string', 'max:200'],
            'price_type' => ['nullable', 'string'],
            'price_type_custom' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'string' => 'O campo :attribute deve ser uma string.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'numeric' => 'O campo :attribute deve ser um número.',
            'min' => 'O campo :attribute deve ser no mínimo :min.',
            'exists' => 'O valor selecionado para :attribute é inválido.',
            'array' => 'O campo :attribute deve ser uma lista.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'título',
            'type' => 'tipo',
            'status' => 'status',
            'city' => 'cidade',
            'city_id' => 'cidade',
            'business_type' => 'tipo de negócio',
            'property_type' => 'tipo de imóvel',
            'category' => 'categoria',
            'price' => 'preço',
            'area' => 'área',
            'rooms' => 'quartos',
            'bathrooms' => 'banheiros',
            'parking' => 'vagas',
            'neighborhood' => 'bairro',
            'address' => 'endereço',
            'amenities' => 'comodidades',
            'features' => 'características',
            'highlights' => 'destaques',
            'price_type' => 'tipo de preço',
            'price_type_custom' => 'tipo de preço personalizado',
        ];
    }
}
