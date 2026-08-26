<?php

namespace App\Services;

use App\Enum\AdvertisementType;
use App\Http\Requests\ServiceStoreRequest;
use App\Http\Requests\ServiceUpdateRequest;
use App\Models\Advertisement;
use App\Models\Service;

class ServiceService
{
    public static function prepareAdvertisement(ServiceStoreRequest|ServiceUpdateRequest $request): Advertisement
    {
        $advertisementData = array_intersect_key($request->validated(), array_flip([
            'city_id',
            'title',
            'description',
            'status',
        ]));

        $advertisementData['created_by'] = auth()->user()->id;
        $advertisementData['type'] = AdvertisementType::SERVICE->value;


        return Advertisement::create($advertisementData);
    }

    public static function prepareService(ServiceStoreRequest|ServiceUpdateRequest $request, int $advertisementId): Service
    {
        $serviceData = array_intersect_key($request->validated(), array_flip([
            'category',
            'price',
            'price_type',
            'price_type_custom',
        ]));

        $serviceData['advertisement_id'] = $advertisementId;
        $serviceData['created_by'] = auth()->user()->id;

        return Service::create($serviceData);
    }

    public static function VerifyOwner(string $id): bool
    {
        $service = Service::findOrFail($id);

        return auth()->user()->id !== $service->created_by && !UserService::isAdmin(auth()->user());
    }
}