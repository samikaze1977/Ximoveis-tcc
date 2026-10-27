<?php

namespace App\Http\Requests;

use App\Enum\AdvertisementStatus;
use App\Enum\PriceType;
use Illuminate\Foundation\Http\FormRequest;

class ServiceSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'min_price' => ['sometimes', 'numeric', 'min:0'],
            'max_price' => ['sometimes', 'numeric', 'min:0', \Illuminate\Validation\Rule::when($this->has('min_price'), ['gte:min_price'])],
            'category' => ['sometimes', 'string', 'max:60'],
            'price_type' => ['sometimes', 'string', 'in:'.implode(',', array_column(PriceType::cases(), 'value'))],
            'city_id' => ['sometimes', 'integer', 'exists:cities,id'],
            'location' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', 'string', 'in:'.implode(',', array_column(AdvertisementStatus::cases(), 'value'))],
            'title' => ['sometimes', 'string', 'max:100'],
            'description' => ['sometimes', 'string'],
        ];
    }
}
