<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'advertisement_id' => ['sometimes', 'integer', 'exists:advertisements,id'],
            'score' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'assessment' => ['sometimes', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'exists' => 'O valor selecionado para :attribute é inválido.',
            'string' => 'O campo :attribute deve ser uma string.',
            'min' => 'O campo :attribute deve ter no mínimo :min.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
        ];
    }

    public function attributes(): array
    {
        return [
            'user_id' => 'ID do usuário',
            'advertisement_id' => 'ID do anúncio',
            'score' => 'Pontuação',
            'assessment' => 'Avaliação',
        ];
    }
}
