<?php

namespace App\Services;

use App\Enum\AdvertisementType;
use App\Http\Requests\ServiceStoreRequest;
use App\Http\Requests\ServiceUpdateRequest;
use App\Models\Advertisement;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;

class ServiceService
{
    public static function prepareAdvertisement(ServiceStoreRequest|ServiceUpdateRequest $request): Advertisement
    {
        $advertisement = new Advertisement();
        $advertisement->fill($request->safe()->only(['title', 'description', 'city_id']));
        $advertisement->created_by = auth()->id();
        $advertisement->type = AdvertisementType::SERVICE;
        $advertisement->status = \App\Enum\AdvertisementStatus::ACTIVE;
        $advertisement->save();
        return $advertisement;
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

    public static function search(array $filters)
    {
        return Service::query()
            ->whereHas('advertisement', fn ($ad) => $ad->where('status', \App\Enum\AdvertisementStatus::ACTIVE))
            ->when(isset($filters['min_price']), function (Builder $query) use ($filters) {
                $query->where('price', '>=', $filters['min_price']);
            })
            ->when(isset($filters['max_price']), function (Builder $query) use ($filters) {
                $query->where('price', '<=', $filters['max_price']);
            })
            ->when(isset($filters['category']), function (Builder $query) use ($filters) {
                $query->where('category', 'like', "%{$filters['category']}%");
            })
            ->when(isset($filters['price_type']), function (Builder $query) use ($filters) {
                $query->where('price_type', $filters['price_type']);
            })
            ->when(isset($filters['city_id']), function (Builder $query) use ($filters) {
                self::whereAdvertisementField($query, 'city_id', $filters['city_id']);
            })
            ->when(isset($filters['status']), function (Builder $query) use ($filters) {
                self::whereAdvertisementField($query, 'status', $filters['status']);
            })
            ->when(isset($filters['title']), function (Builder $query) use ($filters) {
                self::whereAdvertisementFieldLike($query, 'title', $filters['title']);
            })
            ->when(isset($filters['description']), function (Builder $query) use ($filters) {
                self::whereAdvertisementFieldLike($query, 'description', $filters['description']);
            })
            ->when(isset($filters['location']), function (Builder $query) use ($filters) {
                $location = $filters['location'];
                $query->whereExists(function ($query) use ($location) {
                    $query->selectRaw('1')
                        ->from('advertisements')
                        ->join('cities', 'cities.id', '=', 'advertisements.city_id')
                        ->whereColumn('advertisements.id', 'services.advertisement_id')
                        ->where(function ($query) use ($location) {
                            $query->where('cities.name', 'like', "%{$location}%")
                                ->orWhere('cities.state', 'like', "%{$location}%")
                                ->orWhere('cities.acronym', 'like', "%{$location}%");
                        });
                });
            })
            ->orderByDesc('id')->paginate(20)
            ->withQueryString();
    }

    private static function whereAdvertisementField(Builder $query, string $field, mixed $value): void
    {
        $query->whereExists(function ($query) use ($field, $value) {
            $query->selectRaw('1')
                ->from('advertisements')
                ->whereColumn('advertisements.id', 'services.advertisement_id')
                ->where("advertisements.{$field}", $value);
        });
    }

    private static function whereAdvertisementFieldLike(Builder $query, string $field, string $value): void
    {
        $query->whereExists(function ($query) use ($field, $value) {
            $query->selectRaw('1')
                ->from('advertisements')
                ->whereColumn('advertisements.id', 'services.advertisement_id')
                ->where("advertisements.{$field}", 'like', "%{$value}%");
        });
    }
}
