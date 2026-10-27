<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdminUpdateRequest extends FormRequest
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
        //AdminsController::update() reads $request->user_id, so validate that key
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    public function messages():array{
        return([
            'required' => 'O campo :attribute é obrigatório',
            'integer' => 'O campo :attribute deve ser um número',
            'exists' => 'Este :attribute não existe'
        ]);
    }

    public function attributes():array{
        return([
            'user_id' => 'usuário'
        ]);
    }
}
