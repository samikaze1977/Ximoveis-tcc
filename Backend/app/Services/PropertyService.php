<?php

namespace App\Services;
use App\Models\Property;
use App\Models\Advertisement;
use App\Http\Requests\PropertyStoreRequest;
use App\Enum\AdvertisementType;
use Illuminate\Support\Facades\http;
use Illuminate\Database\Eloquent\Builder;


class PropertyService
{
    public static function prepareProperty(PropertyStoreRequest $request, string $id)
    {
        return Property::create(array_merge(
            $request->validated(),
            ['created_by' => auth()->user()->id],
            ['advertisement_id' => $id],
            ['coordinates' => PropertyService::getCoordinates($request->address)]
        ));
    }

    public static function prepareAdvertisement(PropertyStoreRequest $request)
    {
        $advertisement = new Advertisement();
        $advertisement->fill($request->safe()->only(['title', 'description', 'city_id']));
        $advertisement->created_by = auth()->id();
        $advertisement->type = AdvertisementType::PROPERTY;
        $advertisement->status = \App\Enum\AdvertisementStatus::ACTIVE;
        $advertisement->save();
        return $advertisement;
    }

    public static function VerifyOwner(string $id)
    {
        $property = Property::findorfail($id);
        $advertisement = Advertisement::findorfail($property->advertisement_id);
        return auth()->user()->id === $advertisement->created_by;
    }

    public static function search(array $filters, bool $paginate = true)
    {
        $query = Property::query()
            ->whereHas('advertisement', fn ($ad) => $ad->where('status', \App\Enum\AdvertisementStatus::ACTIVE))
            ->when(isset($filters['min_price']), function (Builder $query) use ($filters) {
                $query->where('price', '>=', $filters['min_price']);
            })
            ->when(isset($filters['max_price']), function (Builder $query) use ($filters) {
                $query->where('price', '<=', $filters['max_price']);
            })
            ->when(isset($filters['city_id']), function (Builder $query) use ($filters) {
                $query->whereExists(function ($query) use ($filters) {
                    $query->selectRaw('1')
                        ->from('advertisements')
                        ->whereColumn('advertisements.id', 'properties.advertisement_id')
                        ->where('advertisements.city_id', $filters['city_id']);
                });
            })
            ->when(isset($filters['status']), function (Builder $query) use ($filters) {
                self::whereAdvertisementField($query, 'status', $filters['status']);
            })
            ->when(isset($filters['business_type']), function (Builder $query) use ($filters) {
                $query->where('business_type', $filters['business_type']);
            })
            ->when(isset($filters['property_type']), function (Builder $query) use ($filters) {
                $query->where('property_type', $filters['property_type']);
            })
            ->when(isset($filters['ambient_type']), function (Builder $query) use ($filters) {
                $query->where('ambient_type', $filters['ambient_type']);
            })
            ->when(isset($filters['location']), function (Builder $query) use ($filters) {
                self::whereLocation($query, $filters['location']);
            })
            ->when(isset($filters['neighborhood']), function (Builder $query) use ($filters) {
                $query->where('neighborhood', 'like', "%{$filters['neighborhood']}%");
            })
            ->when(isset($filters['postal_code']), function (Builder $query) use ($filters) {
                $query->where('postal_code', 'like', "%{$filters['postal_code']}%");
            })
            ->when(isset($filters['min_area']), function (Builder $query) use ($filters) {
                $query->where('area', '>=', $filters['min_area']);
            })
            ->when(isset($filters['max_area']), function (Builder $query) use ($filters) {
                $query->where('area', '<=', $filters['max_area']);
            })
            ->when(isset($filters['rooms']), function (Builder $query) use ($filters) {
                $query->where('rooms', $filters['rooms']);
            })
            ->when(isset($filters['min_rooms']), function (Builder $query) use ($filters) {
                $query->where('rooms', '>=', $filters['min_rooms']);
            })
            ->when(isset($filters['max_rooms']), function (Builder $query) use ($filters) {
                $query->where('rooms', '<=', $filters['max_rooms']);
            })
            ->when(isset($filters['bathrooms']), function (Builder $query) use ($filters) {
                $query->where('bathrooms', $filters['bathrooms']);
            })
            ->when(isset($filters['min_bathrooms']), function (Builder $query) use ($filters) {
                $query->where('bathrooms', '>=', $filters['min_bathrooms']);
            })
            ->when(isset($filters['parking']), function (Builder $query) use ($filters) {
                $query->where('parking', $filters['parking']);
            })
            ->when(isset($filters['min_parking']), function (Builder $query) use ($filters) {
                $query->where('parking', '>=', $filters['min_parking']);
            })
            ->when(isset($filters['construction_year']), function (Builder $query) use ($filters) {
                $query->where('construction_year', $filters['construction_year']);
            })
            ->when(isset($filters['min_construction_year']), function (Builder $query) use ($filters) {
                $query->where('construction_year', '>=', $filters['min_construction_year']);
            })
            ->when(isset($filters['max_construction_year']), function (Builder $query) use ($filters) {
                $query->where('construction_year', '<=', $filters['max_construction_year']);
            })
            ->when(isset($filters['floor']), function (Builder $query) use ($filters) {
                $query->where('floor', $filters['floor']);
            })
            ->when(isset($filters['min_guest_capacity']), function (Builder $query) use ($filters) {
                $query->where('guest_capacity', '>=', $filters['min_guest_capacity']);
            })
            ->when(isset($filters['max_price_condominium']), function (Builder $query) use ($filters) {
                $query->where('price_condominium', '<=', $filters['max_price_condominium']);
            })
            ->when(!empty($filters['amenities']), function (Builder $query) use ($filters) {
                foreach ($filters['amenities'] as $amenity) {
                    $query->whereJsonContains('amenities', $amenity);
                }
            })
            ->orderByDesc('id');
        if (! $paginate) return $query;
        return $query->paginate(20)->withQueryString()
            ->through(fn ($property) => $property->makeHidden(['coordinates', 'address', 'postal_code']));
    }

    private static function whereAdvertisementField(Builder $query, string $field, mixed $value): void
    {
        $query->whereExists(function ($query) use ($field, $value) {
            $query->selectRaw('1')
                ->from('advertisements')
                ->whereColumn('advertisements.id', 'properties.advertisement_id')
                ->where("advertisements.{$field}", $value);
        });
    }

    private static function whereLocation(Builder $query, string $location): void
    {
        $query->where(function (Builder $query) use ($location) {
            $query->where('neighborhood', 'like', "%{$location}%")
                ->orWhere('address', 'like', "%{$location}%")
                ->orWhere('postal_code', 'like', "%{$location}%")
                ->orWhereExists(function ($query) use ($location) {
                    $query->selectRaw('1')
                        ->from('advertisements')
                        ->join('cities', 'cities.id', '=', 'advertisements.city_id')
                        ->whereColumn('advertisements.id', 'properties.advertisement_id')
                        ->where(function ($query) use ($location) {
                            $query->where('cities.name', 'like', "%{$location}%")
                                ->orWhere('cities.state', 'like', "%{$location}%")
                                ->orWhere('cities.acronym', 'like', "%{$location}%");
                        });
                });
        });
    }
    
    public static function AddressFromCep(string $cep)
    {
        $url = "https://viacep.com.br/ws/{$cep}/json/";

        $response = http::timeout(60)->get($url);

        if($response->failed()){
            return 500;
        }else if (isset($response['erro'])) {
            return 404;
        }
        

        return [
            'street' => $response['logradouro'],
            'neighborhood' => $response['bairro'],
            'city' => $response['localidade'],
            'state' => $response['uf'],
        ];
    }

    public static function getCoordinates(string $address){
        if (! config('services.mapbox.access_token')) return null;
        try {
            $response = http::connectTimeout(5)->timeout(10)->get('https://api.mapbox.com/search/geocode/v6/forward', [
                'q' => $address, 'limit' => 1, 'access_token' => config('services.mapbox.access_token'),
            ]);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            return null;
        }

        if($response->failed() || empty($response['features'])){
            return null;
        }

        return $coordinates = array_reverse($response['features'][0]['geometry']['coordinates']);
    }
}
