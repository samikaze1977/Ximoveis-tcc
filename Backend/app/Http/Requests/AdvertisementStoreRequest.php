<?php

namespace App\Http\Requests;

use App\Enum\AdvertisementStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Enum\AdvertisementType;

class AdvertisementStoreRequest extends FormRequest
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
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:'.implode(',', array_column(AdvertisementStatus::cases(), 'value'))],
            'type' => ['required', 'in:'.implode(',', array_column(AdvertisementType::cases(), 'value'))]
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'exists' => 'O valor selecionado para :attribute é inválido.',
            'string' => 'O campo :attribute deve ser uma string.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
            'in' => 'O valor selecionado para :attribute é inválido.',
        ];
    }

    public function attributes(): array
    {
        return [
            'user_id' => 'ID do usuário',
            'city_id' => 'ID da cidade',
            'title' => 'Título',
            'description' => 'Descrição',
            'status' => 'Status',
            'type' => 'Tipo',
        ];
    }
}
