<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UserLoginRequest extends FormRequest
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
            'email' => ['required_without_all:cpf,username', 'email', 'max:254'],
            'cpf' => ['required_without_all:email,username', 'string', 'max:11', 'min:11'],
            'username' => ['required_without_all:email,cpf', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(){
        return ([
            'email' => 'Formato de email inválido',
            'password.required' => 'A senha é obrigatória',
            'password.string' => 'O campo senha deve ser um texto',
            'cpf.required_without_all' => 'O CPF é obrigatório',
            'cpf.string' => 'O campo CPF deve ser um texto',
            'cpf.max' => 'O campo CPF deve ter no máximo 11 caracteres',
            'cpf.min' => 'O campo CPF deve ter no mínimo 11 caracteres',
            'username.required_without_all' => 'Informe o usuário',
        ]);
    }


}
