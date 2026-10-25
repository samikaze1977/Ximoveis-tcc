<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NearbyPlacesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'keyword' => ['required', 'string', 'min:2', 'max:100'],
            'radius' => ['sometimes', 'integer', 'min:1', 'max:50000'],
            'type' => ['sometimes', 'string', 'max:50'],
            'max_results' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ];
    }
}
