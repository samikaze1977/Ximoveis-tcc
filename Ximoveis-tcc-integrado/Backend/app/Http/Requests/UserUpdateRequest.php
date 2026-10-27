<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\Cpf;
use App\Rules\PasswordBytes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserUpdateRequest extends FormRequest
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
    /** Quem devolve o perfil inteiro pode mandar o CPF formatado; compara-se pelos dígitos. */
    protected function prepareForValidation(): void
    {
        if ($this->has('cpf')) {
            $this->merge(['cpf' => Cpf::digits($this->input('cpf'))]);
        }
    }

    public function rules(): array
    {
        //the user being edited owns these values already, so it must not
        //collide with itself when the form is resubmitted unchanged
        $userId = $this->route('user');

        //only the value already on record is accepted, so a client may echo the
        //whole profile form back untouched while a real change is still refused
        $currentCpf = User::whereKey($userId)->value('cpf');

        return [
            'name' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'max:254', Rule::unique('users', 'email')->ignore($userId)],
            //8 a 72: o bcrypt corta o que passa de 72 bytes; PasswordBytes confere os bytes
            'password' => ['sometimes', 'confirmed', 'string', 'min:8', 'max:72', new PasswordBytes],
            'phone_number' => ['sometimes', Rule::unique('users', 'phone_number')->ignore($userId), 'string', 'max:20'],
            //changing the CPF here would bypass the document check that
            //UserService::prepareUser() enforces at registration, leaving the
            //stored document_status describing the previous document. Rejected
            //loudly rather than dropped, so the caller is never misled.
            'cpf' => ['sometimes', Rule::in([$currentCpf])],
            //a foto chega como arquivo e é gravada pelo servidor; avatar_url
            //nunca é aceito como texto, senão o cliente apontaria a foto do
            //perfil para qualquer endereço
            'avatar' => ['sometimes', 'image', 'max:5120'],
            'remove_avatar' => ['sometimes', 'boolean'],
        ];
    }

    public function messages():array{
        return([
            'string' => 'O campo :attribute deve ser um texto',
            'name.max' => 'O campo :attribute não deve exceder a quantidade de caracteres predefinida',
            'email.max' => 'O campo :attribute não deve exceder a quantidade de caracteres predefinida',
            'unique' => 'Este :attribute já está cadastrado',
            'email' => 'Digite um :attribute válido',
            'password.confirmed' => 'Os campos de senha não coincidem',
            'password.min' => 'A senha deve ter no mínimo 8 caracteres',
            'password.max' => 'A senha deve ter no máximo 72 caracteres',
            'cpf.in' => 'A alteração de CPF não é permitida por esta rota',
            'avatar.image' => 'O arquivo enviado precisa ser uma imagem',
            'avatar.max' => 'A foto não pode passar de 5 MB',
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
            'avatar' => 'foto de perfil'
        ]);
    }
}
