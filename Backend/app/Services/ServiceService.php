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
        $advertisement = $request->validated();

        $advertisement['created_by'] = auth()->user()->id;
        $advertisement['type'] = AdvertisementType::SERVICE->value;


        return Advertisement::create($advertisement);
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

        return Service::create($serviceData);
    }

    public static function isAdminOrOwner(string $id): bool
    {
        $service = Service::findOrFail($id);
        $advertisement = Advertisement::findOrFail($service->advertisement_id);

        return auth()->user()->id === $advertisement->created_by || UserService::isAdmin(auth()->user());
    }
}