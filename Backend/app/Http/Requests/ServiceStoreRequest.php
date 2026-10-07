<?php

namespace App\Http\Requests;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\ContactType;
use App\Enum\MediaType;
use App\Enum\PriceType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ServiceStoreRequest extends FormRequest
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
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:' . implode(',', array_column(AdvertisementStatus::cases(), 'value'))],
            'category' => ['required', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0'],
            'price_type' => ['nullable', 'string', 'in:' . implode(',', array_column(PriceType::cases(), 'value'))],
            'price_type_custom' => ['nullable', 'string', 'max:60', 'required_if:price_type,Other'],
            'contacts' => ['required', 'array', 'min:1', 'max:3'],
            'contacts.*.contact_type' => ['required', 'string', 'in:' . implode(',', array_column(ContactType::cases(), 'value'))],
            'contacts.*.contact_name' => ['required', 'string', 'max:80'],
            'contacts.*.contact_value' => ['required', 'string', 'max:100'],
            'contacts.*.order' => ['sometimes', 'integer', 'min:1', 'max:3'],
            'medias' => ['required', 'array', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'exists' => 'O campo :attribute deve existir na tabela correspondente.',
            'string' => 'O campo :attribute deve ser uma string.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
            'numeric' => 'O campo :attribute deve ser um número.',
            'min' => 'O campo :attribute deve ser no mínimo :min.',
            'in' => 'O campo :attribute deve ser um dos seguintes valores: :values.',
            'required_if' => 'O campo :attribute é obrigatório quando o tipo de preço é "Other".',
        ];
    }

    public function attributes(): array
    {
        return [
            'advertisement_id' => 'ID do anúncio',
            'city_id' => 'cidade',
            'title' => 'título',
            'description' => 'descrição',
            'status' => 'status',
            'category' => 'categoria',
            'price' => 'preço',
            'price_type' => 'tipo de preço',
            'price_type_custom' => 'tipo de preço personalizado',
            'contacts' => 'contatos',
            'contacts.*.contact_type' => 'tipo do contato',
            'contacts.*.contact_name' => 'nome do contato',
            'contacts.*.contact_value' => 'valor do contato',
            'contacts.*.order' => 'ordem do contato',
            'medias' => 'mídias',
            'medias.*.media_type' => 'tipo da mídia',
            'medias.*.url' => 'URL da imagem',
            'medias.*.order' => 'ordem da mídia',
        ];
    }
}
