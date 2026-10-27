<?php

namespace App\Http\Requests;

use App\Enum\MediaType;
use Illuminate\Foundation\Http\FormRequest;

class MediasStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'advertisement_id' => ['required', 'integer', 'exists:advertisements,id'],
            'media_type' => ['required', 'string', 'in:'.implode(',', array_column(MediaType::cases(), 'value'))],
            'url' => ['required', 'string', 'max:500'],
            'order' => ['sometimes', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'exists' => 'O valor selecionado para :attribute é inválido.',
            'string' => 'O campo :attribute deve ser uma string.',
            'url' => 'A URL informada para :attribute é inválida.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
            'in' => 'O valor selecionado para :attribute é inválido.',
        ];
    }

    public function attributes(): array
    {
        return [
            'advertisement_id' => 'ID do anúncio',
            'media_type' => 'Tipo da mídia',
            'url' => 'URL',
            'order' => 'Ordem',
        ];
    }
}
