<?php

namespace App\Http\Requests;

use App\Rules\Cpf;
use App\Rules\PasswordBytes;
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
    /** "123.456.789-09" chega e vira "12345678909" antes de validar, gravar e consultar a API de CPF. */
    protected function prepareForValidation(): void
    {
        $this->merge(['cpf' => Cpf::digits($this->input('cpf'))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            //8 a 72: o bcrypt corta o que passa de 72 bytes; PasswordBytes confere os bytes
            'password' => ['required', 'confirmed', 'string', 'min:8', 'max:72', new PasswordBytes],
            'phone_number' => ['required', 'unique:users,phone_number', 'string', 'max:20'],
            'cpf' => ['required', 'unique:users,cpf', 'string', 'digits:11', new Cpf],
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
            'password.min' => 'A senha deve ter no mínimo 8 caracteres',
            'password.max' => 'A senha deve ter no máximo 72 caracteres',
            'cpf.digits' => 'O CPF deve ter 11 dígitos',
            'max' => ':attribute inválido',
            'min' => ':attribute inválido'
        ]);
    }

    public function attributes():array{
        return([
            'name' => 'nome',
            'email' => 'e-mail',
            'password' => 'senha',
            'phone_number' => 'número de telefone',
            'cpf' => 'CPF'
        ]);
    }
}
