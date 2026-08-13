<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UserStoreRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'string'],
            'phone_number' => ['required', 'unique:users,phone_number', 'string', 'max:20'],
            'cpf' => ['required', 'unique:users,cpf', 'string', 'max:11', 'min:11'],
        ];
    }

    public function messages():array{
        return([
            'required' => 'O campo :attribute é obrigatório',
            'string' => 'O campo :attribute deve ser um texto',
            'name.max' => 'O campo :attribute não deve exceder a quantidade de caracteres predefinida',
            'email.max' => 'O campo :attribute não deve exceder a quantidade de caracteres predefinida',
            'unique' => 'Este :attribute já está cadastrado',
            'email' => 'digite um :attribute válido',
            'password.confirmed' => 'os campos de senha não coincidem',
            'max' => ':attribute inválido',
            'min' => ':attribute inválido'
        ]);
    }

    public function attributes():array{
        return([
            'name' => 'nome',
            'email' => 'e-mail',
            'password' => 'senha', 
            'phone_number' => 'número de telefone'
        ]);
    }
}
