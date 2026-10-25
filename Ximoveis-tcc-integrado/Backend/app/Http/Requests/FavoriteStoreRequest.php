<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FavoriteStoreRequest extends FormRequest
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
            'advertisement_id' => ['required', 'integer', 'exists:advertisements,id']
        ];
    }

    public function messages(){
        return [
            'required' => 'O :attribute é obrigatório',
            'integer' => ':attribute deve ser um número inteiro',
            'exists' => ':attribute fornecido é inexistente'
        ];
    }

    public function attributes(){
        return [
            'advertisement_id' => 'ID do anúncio'
        ];
    }
}
