<?php

namespace App\Services;
use App\Models\Property;
use App\Models\Advertisement;
use App\Http\Requests\PropertyStoreRequest;
use App\Http\Requests\PropertyUpdateRequest;

class PropertyService
{
    public static function prepareProperty(PropertyStoreRequest $request)
    {
        return Property::create([
            $request->validated()
        ]);
    }

    public static function prepareAdvertisement(PropertyStoreRequest $request)
    {
        return Advertisement::create([
            $request->validated(),
            'created_by' => auth()->user()->id
        ]);
    }

    public static function VerifyOwner(string $id)
    {
        return auth()->user()->id === Property::findorfail($id)->created_by;
    }
    
}
