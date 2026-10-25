<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserPreferencesUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['sometimes', 'integer'],
            'city_id' => ['sometimes', 'integer'],
            'business_type' => ['sometimes', 'string'],
            'property_type' => ['sometimes', 'string'],
            'minimun_price' => ['sometimes', 'numeric'],
            'maximum_price' => ['sometimes', 'numeric'],
            'minimun_area' => ['sometimes', 'numeric'],
            'minimun_rooms' => ['sometimes', 'integer'],
            'minimun_bathrooms' => ['sometimes', 'integer'],
            'minimun_parking' => ['sometimes', 'integer'],
            'neighborhood' => ['sometimes', 'string', 'max:255'],
            'ambient_type' => ['sometimes', 'string'],
            'amenities' => ['sometimes', 'string'],
            'service_category' => ['sometimes', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'numeric' => 'O campo :attribute deve ser numérico.',
            'string' => 'O campo :attribute deve ser uma string.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
        ];
    }

    public function attributes(): array
    {
        return [
            'user_id' => 'ID do usuário',
            'city_id' => 'ID da cidade',
            'business_type' => 'Tipo de negócio',
            'property_type' => 'Tipo de imóvel',
            'minimun_price' => 'Preço mínimo',
            'maximum_price' => 'Preço máximo',
            'minimun_area' => 'Área mínima',
            'minimun_rooms' => 'Quartos mínimos',
            'minimun_bathrooms' => 'Banheiros mínimos',
            'minimun_parking' => 'Vagas mínimas',
            'neighborhood' => 'Bairro',
            'ambient_type' => 'Tipo de ambiente',
            'amenities' => 'Comodidades',
            'service_category' => 'Categoria de serviço',
        ];
    }
}
