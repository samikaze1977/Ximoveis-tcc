<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TagsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', 'unique:tags,slug'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'string' => 'O campo :attribute deve ser uma string.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
            'unique' => 'O valor informado para :attribute já está em uso.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nome',
            'slug' => 'Slug',
        ];
    }
}
