<?php

namespace App\Services;
use App\Models\Advertisement;
use App\Http\Requests\AdvertisementStoreRequest;

class AdvertisementService
{
    public static function prepareAdvertisement(AdvertisementStoreRequest $request)
    {
        return Advertisement::create($request->validated());
    }
}