<?php

namespace App\Http\Requests;

use App\Rules\Cpf;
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
    /** O CPF pode chegar formatado ("123.456.789-09"); a conta é buscada pelos 11 dígitos gravados. */
    protected function prepareForValidation(): void
    {
        if ($this->has('cpf')) {
            //sem dígito nenhum (lixo, ou o campo vazio ao lado de um e-mail) o CPF não existe:
            //null faz o controller seguir pelo e-mail em vez de buscar a conta de CPF ""
            $this->merge(['cpf' => Cpf::digits($this->input('cpf')) ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required_without:cpf', 'email', 'max:254'],
            //sem o cálculo dos dígitos verificadores: contas antigas guardam o CPF que
            //a API externa aceitou, e conferir de novo as trancaria para fora
            'password' => ['required', 'string'],
            'cpf' => ['required_without:email', 'nullable', 'string', 'digits:11'],
        ];
    }

    public function messages(){
        return ([
            'email' => 'Formato de email inválido',
            'password.required' => 'A senha é obrigatória',
            'password.string' => 'O campo senha deve ser um texto',
            'cpf.required_without:email' => 'O CPF é obrigatório',
            'cpf.string' => 'O campo CPF deve ser um texto',
            'cpf.digits' => 'O CPF deve ter 11 dígitos',
        ]);
    }


}
