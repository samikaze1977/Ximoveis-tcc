<?php

namespace App\Services;
use App\Models\Advertisement;
use App\Http\Requests\AdvertisementStoreRequest;

class AdvertisementService
{
    public static function prepareAdvertisement(AdvertisementStoreRequest $request)
    {
        $advertisement = new Advertisement($request->validated());
        $advertisement->created_by = auth()->user()->id;
        return $advertisement;
    }
}