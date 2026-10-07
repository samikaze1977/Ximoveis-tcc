<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Enum\BusinessType;
use App\Enum\AdvertisementStatus;
use App\Enum\ContactType;
use App\Enum\PropertyType;
use App\Enum\AmbientType;
use App\Enum\Amenities;

class PropertyStoreRequest extends FormRequest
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
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:'.implode(',', array_column(AdvertisementStatus::cases(), 'value'))],
            'business_type' => ['required', 'string', 'in:'.implode(',', array_column(BusinessType::cases(), 'value'))],
            'property_type' => ['required', 'string', 'in:'.implode(',', array_column(PropertyType::cases(), 'value'))],
            'property_type_custom' => ['sometimes', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0'],
            'area' => ['nullable', 'numeric', 'min:0'],
            'rooms' => ['required', 'integer', 'min:1'],
            'bathrooms' => ['required', 'integer', 'min:1'],
            'parking' => ['required', 'integer', 'min:0'],
            'neighborhood' => ['required', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:9'],
            'address' => ['required', 'string', 'max:200'],
            'ambient_type' => ['required', 'string', 'in:'.implode(',', array_column(AmbientType::cases(), 'value'))],
            'floor' => ['nullable', 'integer', 'min:0'],
            'construction_year' => ['nullable', 'integer', 'min:1800', 'max:'.date('Y')],
            'guest_capacity' => ['nullable', 'integer', 'min:1'],
            'price_condominium' => ['nullable', 'numeric', 'min:0'],
            'price_urban_property_tax' => ['nullable', 'numeric', 'min:0'],
            'amenities' => ['nullable', 'array', 'in:'.implode(',', array_column(Amenities::cases(), 'value'))],
            'contacts' => ['required', 'array', 'min:1', 'max:3'],
            'contacts.*.contact_type' => ['required', 'string', 'in:'.implode(',', array_column(ContactType::cases(), 'value'))],
            'contacts.*.contact_name' => ['required', 'string', 'max:80'],
            'contacts.*.contact_value' => ['required', 'string', 'max:100'],
            'contacts.*.order' => ['sometimes', 'integer', 'min:1', 'max:3'],
            'medias' => ['required', 'array', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'string' => 'O campo :attribute deve ser uma string.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'numeric' => 'O campo :attribute deve ser um número.',
            'min' => 'O campo :attribute deve ser no mínimo :min.',
            'in' => 'O campo :attribute deve ser um dos seguintes valores: :values.',
            'exists' => 'O campo :attribute deve existir na tabela correspondente.',
        ];
    }

    public function attributes(): array
    {
        return [
            'city_id' => 'cidade',
            'title' => 'título',
            'description' => 'descrição',
            'status' => 'status',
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
            'amenities' => 'comodidades',
            'contacts' => 'contatos',
            'contacts.*.contact_type' => 'tipo do contato',
            'contacts.*.contact_name' => 'nome do contato',
            'contacts.*.contact_value' => 'valor do contato',
            'contacts.*.order' => 'ordem do contato',
        ];
    }
}
