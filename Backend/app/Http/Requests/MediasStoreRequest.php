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
            'file' => ['required_without:url', 'nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/x-msvideo', 'max:102400'],
            'url' => ['required_without:file', 'nullable', 'string', 'max:500', 'regex:/^(\/storage\/|https?:\/\/.*\/storage\/)/i'],
            'media_type' => ['nullable', 'string', 'in:'.implode(',', array_column(MediaType::cases(), 'value'))],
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
            'file' => 'arquivo',
            'order' => 'Ordem',
        ];
    }
}
