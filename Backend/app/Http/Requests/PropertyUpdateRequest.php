<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Enum\AdvertisementStatus;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Enum\AmbientType;
use App\Enum\Amenities;

class PropertyUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'advertisement_id' => ['required', 'integer', 'exists:advertisements,id'],
            'city_id' => ['sometimes', 'integer', 'exists:citys,id'],
            'title' => ['sometimes', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', 'in:'.implode(',', array_column(AdvertisementStatus::cases(), 'value'))],
            'type' => ['sometimes', 'string', 'in:Property,Service'],
            'business_type' => ['sometimes', 'string', 'in:'.implode(',', array_column(BusinessType::cases(), 'value'))],
            'property_type' => ['sometimes', 'string', 'in:'.implode(',', array_column(PropertyType::cases(), 'value'))],
            'property_type_custom' => ['sometimes', 'string', 'max:60'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'area' => ['nullable', 'numeric', 'min:0'],
            'rooms' => ['sometimes', 'integer', 'min:1'],
            'bathrooms' => ['sometimes', 'integer', 'min:1'],
            'parking' => ['sometimes', 'integer', 'min:0'],
            'neighborhood' => ['sometimes', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:9'],
            'address' => ['sometimes', 'string', 'max:200'],
            'ambient_type' => ['sometimes', 'string', 'in:'.implode(',', array_column(AmbientType::cases(), 'value'))],
            'floor' => ['nullable', 'integer', 'min:0'],
            'construction_year' => ['nullable', 'integer', 'min:1800', 'max:'.date('Y')],
            'guest_capacity' => ['nullable', 'integer', 'min:1'],
            'price_condominium' => ['nullable', 'numeric', 'min:0'],
            'price_urban_property_tax' => ['nullable', 'numeric', 'min:0'],
            'amenities' => ['nullable', 'array', 'in:'.implode(',', array_column(Amenities::cases(), 'value'))],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'numeric' => 'O campo :attribute deve ser um número.',
            'string' => 'O campo :attribute deve ser uma string.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
            'min' => 'O campo :attribute deve ter no mínimo :min.',
            'in' => 'O campo :attribute deve ser um dos seguintes valores: :values.',

        ];
    }

    public function attributes(): array
    {
        return [
            'city_id' => 'cidade',
            'title' => 'título',
            'description' => 'descrição',
            'status' => 'status',
            'type' => 'tipo de anúncio',
            'business_type' => 'tipo de negócio',
            'property_type' => 'tipo de imóvel',
            'property_type_custom' => 'tipo de imóvel personalizado',
            'price' => 'preço',
            'area' => 'área',
            'rooms' => 'quartos',
            'bathrooms' => 'banheiros',
            'parking' => 'vagas de estacionamento',
            'neighborhood' => 'bairro',
            'postal_code' => 'CEP',
            'address' => 'endereço',
            'ambient_type' => 'tipo de ambiente',
            'floor' => 'andar',
            'construction_year' => 'ano de construção',
            'guest_capacity' => 'capacidade de hóspedes',
            'price_condominium' => 'preço do condomínio',
            'price_urban_property_tax' => 'preço do IPTU',
            'amenities' => 'comodidades'
        ];
    }
}
