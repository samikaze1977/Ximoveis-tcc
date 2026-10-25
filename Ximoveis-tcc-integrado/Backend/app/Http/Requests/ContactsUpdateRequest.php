<?php

namespace App\Http\Requests;

use App\Enum\ContactType;
use Illuminate\Foundation\Http\FormRequest;

class ContactsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'advertisement_id' => ['sometimes', 'integer', 'exists:advertisements,id'],
            'contact_type' => ['sometimes', 'string', 'in:'.implode(',', array_column(ContactType::cases(), 'value'))],
            'contact_name' => ['sometimes', 'string', 'max:80'],
            'contact_value' => ['sometimes', 'string', 'max:100'],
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
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
            'in' => 'O valor selecionado para :attribute é inválido.',
        ];
    }

    public function attributes(): array
    {
        return [
            'advertisement_id' => 'ID do anúncio',
            'contact_type' => 'Tipo de contato',
            'contact_name' => 'Nome do contato',
            'contact_value' => 'Valor do contato',
            'order' => 'Ordem',
        ];
    }
}
