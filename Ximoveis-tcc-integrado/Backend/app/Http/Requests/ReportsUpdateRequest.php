<?php

namespace App\Http\Requests;

use App\Enum\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;

class ReportsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'advertisement_id' => ['sometimes', 'integer', 'exists:advertisements,id'],
            'reason' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:'.implode(',', array_column(ReportStatus::cases(), 'value'))],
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
            'user_id' => 'ID do usuário',
            'advertisement_id' => 'ID do anúncio',
            'reason' => 'Motivo',
            'status' => 'Status',
        ];
    }
}
