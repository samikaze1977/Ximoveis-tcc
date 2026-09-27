<?php

namespace App\Http\Requests;

use App\Enum\AdvertisementStatus;
use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use Illuminate\Foundation\Http\FormRequest;

class PropertySearchRequest extends FormRequest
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
            'location' => ['sometimes', 'string', 'max:100'],
            'city_id' => ['sometimes', 'integer', 'exists:cities,id'],
            'neighborhood' => ['sometimes', 'string', 'max:80'],
            'postal_code' => ['sometimes', 'string', 'max:9'],
            'status' => ['sometimes', 'string', 'in:'.implode(',', array_column(AdvertisementStatus::cases(), 'value'))],
            'business_type' => ['sometimes', 'string', 'in:'.implode(',', array_column(BusinessType::cases(), 'value'))],
            'property_type' => ['sometimes', 'string', 'in:'.implode(',', array_column(PropertyType::cases(), 'value'))],
            'ambient_type' => ['sometimes', 'string', 'in:'.implode(',', array_column(AmbientType::cases(), 'value'))],
            'min_area' => ['sometimes', 'numeric', 'min:0'],
            'max_area' => ['sometimes', 'numeric', 'min:0', 'gte:min_area'],
            'rooms' => ['sometimes', 'integer', 'min:1'],
            'min_rooms' => ['sometimes', 'integer', 'min:1'],
            'max_rooms' => ['sometimes', 'integer', 'min:1', 'gte:min_rooms'],
            'bathrooms' => ['sometimes', 'integer', 'min:1'],
            'min_bathrooms' => ['sometimes', 'integer', 'min:1'],
            'parking' => ['sometimes', 'integer', 'min:0'],
            'min_parking' => ['sometimes', 'integer', 'min:0'],
            'construction_year' => ['sometimes', 'integer', 'min:1800', 'max:'.date('Y')],
            'min_construction_year' => ['sometimes', 'integer', 'min:1800', 'max:'.date('Y')],
            'max_construction_year' => ['sometimes', 'integer', 'min:1800', 'max:'.date('Y'), 'gte:min_construction_year'],
            'floor' => ['sometimes', 'integer', 'min:0'],
            'min_guest_capacity' => ['sometimes', 'integer', 'min:1'],
            'max_price_condominium' => ['sometimes', 'numeric', 'min:0'],
            'amenities' => ['sometimes', 'array'],
        ];
    }
}
