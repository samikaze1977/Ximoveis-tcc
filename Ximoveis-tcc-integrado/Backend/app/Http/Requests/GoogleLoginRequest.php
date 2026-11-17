<?php

namespace App\Http\Requests;

use App\Rules\Cpf;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Continuar com o Google". A mesma rota atende os dois momentos:
 *
 * 1. só `credential` (o token do Google): entra na conta que já existe ou
 *    avisa que falta completar o cadastro;
 * 2. `credential` + CPF e telefone: cria a conta. O Google informa nome e
 *    e-mail, mas anunciar exige CPF (RF002) e o contato do anunciante é o
 *    telefone, então esses dois continuam sendo pedidos. Senha não é pedida.
 */
class GoogleLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** "123.456.789-09" vira "12345678909", como no cadastro comum. */
    protected function prepareForValidation(): void
    {
        if ($this->has('cpf')) {
            $this->merge(['cpf' => Cpf::digits($this->input('cpf')) ?: null]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            //um token de identidade do Google tem por volta de 1 a 2 mil caracteres
            'credential' => ['required', 'string', 'max:4096'],
            'name' => ['nullable', 'string', 'min:3', 'max:100'],
            'cpf' => ['nullable', 'required_with:phone_number', 'string', 'digits:11', new Cpf, 'unique:users,cpf'],
            'phone_number' => ['nullable', 'required_with:cpf', 'string', 'max:20', 'unique:users,phone_number'],
        ];
    }

    public function messages(): array
    {
        return [
            'credential.required' => 'Não recebemos a confirmação do Google. Tente de novo.',
            'credential.max' => 'Não recebemos a confirmação do Google. Tente de novo.',
            'required_with' => 'O campo :attribute é obrigatório',
            'string' => 'O campo :attribute deve ser um texto',
            'unique' => 'Este :attribute já está cadastrado',
            'cpf.digits' => 'O CPF deve ter 11 dígitos',
            'name.min' => 'Informe seu nome completo',
            'max' => ':attribute inválido',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'phone_number' => 'número de telefone',
            'cpf' => 'CPF',
        ];
    }
}
