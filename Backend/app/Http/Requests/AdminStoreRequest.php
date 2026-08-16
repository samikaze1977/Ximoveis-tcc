<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdminStoreRequest extends FormRequest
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
        //AdminsController::store() reads $request->user_id and hands it straight
        //to the insert, so an unknown id would only fail at the foreign key and
        //an already promoted one would only fail at the unique index
        return [
            'user_id' => ['required', 'integer', 'exists:users,id', 'unique:admins,user_id'],
        ];
    }

    public function messages():array{
        return([
            'required' => 'O campo :attribute é obrigatório',
            'integer' => 'O campo :attribute deve ser um número',
            'exists' => 'Este :attribute não existe',
            'unique' => 'Este :attribute já é um administrador'
        ]);
    }

    public function attributes():array{
        return([
            'user_id' => 'usuário'
        ]);
    }
}
