<?php

namespace App\Services;
use App\Models\Property;
use App\Models\Advertisement;
use App\Http\Requests\PropertyStoreRequest;
use App\Enum\AdvertisementType;
use Illuminate\Support\Facades\http;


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
        return Advertisement::create(array_merge(
            $request->validated(),
            [
                'created_by' => auth()->user()->id,
                'type' => AdvertisementType::PROPERTY->value,
            ]
        ));
    }

    public static function VerifyOwner(string $id)
    {
        $property = Property::findorfail($id);
        $advertisement = Advertisement::findorfail($property->advertisement_id);
        return auth()->user()->id === $advertisement->created_by;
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
        $url = 'https://api.mapbox.com/search/geocode/v6/forward?q='.$address.'&limit=1&access_token='.env('COORDINATES_API_TOKEN');
        $response = http::timeout(60)->get($url);

        if($response->failed() || empty($response['features'])){
            return null;
        }

        return $coordinates = array_reverse($response['features'][0]['geometry']['coordinates']);
    }
}
