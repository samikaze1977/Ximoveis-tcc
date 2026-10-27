<?php

namespace App\Http\Requests;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\PriceType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ServiceUpdateRequest extends FormRequest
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
            'advertisement_id' => ['sometimes', 'integer', 'exists:advertisements,id'],
            'city_id' => ['sometimes', 'integer', 'exists:cities,id'],
            'title' => ['sometimes', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', 'in:' . implode(',', array_column(AdvertisementStatus::cases(), 'value'))],
            'category' => ['sometimes', 'string', 'max:60'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'price_type' => ['sometimes', 'string', 'in:' . implode(',', array_column(PriceType::cases(), 'value'))],
            'price_type_custom' => ['nullable', 'string', 'max:60', 'required_if:price_type,Other'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'sometimes' => 'O campo :attribute não foi enviado.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'exists' => 'O campo :attribute deve existir na tabela correspondente.',
            'string' => 'O campo :attribute deve ser uma string.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
            'numeric' => 'O campo :attribute deve ser um número.',
            'min' => 'O campo :attribute deve ser no mínimo :min.',
            'in' => 'O campo :attribute deve ser um dos seguintes valores: :values.',
            'required_if' => 'O campo :attribute é obrigatório quando o tipo de preço é "Other".',
        ];
    }

    public function attributes(): array
    {
        return [
            'advertisement_id' => 'ID do anúncio',
            'city_id' => 'cidade',
            'title' => 'título',
            'description' => 'descrição',
            'status' => 'status',
            'category' => 'categoria',
            'price' => 'preço',
            'price_type' => 'tipo de preço',
            'price_type_custom' => 'tipo de preço personalizado',
        ];
    }
}
