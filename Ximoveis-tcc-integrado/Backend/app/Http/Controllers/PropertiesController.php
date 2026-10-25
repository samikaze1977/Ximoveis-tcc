<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyUpdateRequest;
use App\Http\Requests\PropertySearchRequest;
use App\Http\Requests\NaturalLanguagePropertySearchRequest;
use App\Models\Property;
use DB;
use App\Http\Requests\PropertyStoreRequest;
use App\Services\GeocodingService;
use App\Services\PropertyService;
use App\Models\Advertisement;
use Illuminate\Routing\Controller;
use App\Services\NaturalLanguagePropertySearchService;
use RuntimeException;

class PropertiesController extends Controller
{

    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->except(['index', 'show']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(PropertySearchRequest $request)
    {
        $properties = PropertyService::search($request->validated());

        return response()->json($properties, 200);
    }

    public function naturalLanguageSearch(
        NaturalLanguagePropertySearchRequest $request,
        NaturalLanguagePropertySearchService $searchService
    )
    {
        try {
            return response()->json(\App\Services\AiSearchResult::withCards($searchService->search($request->validated('text'))), 200);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage(), 'error' => 'ai_unavailable'], 503);
        }
    }

    
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PropertyStoreRequest $request)
    {
        $property = DB::transaction(function() use ($request) {
            $advertisement = propertyService::prepareAdvertisement($request);
            return propertyService::prepareProperty($request, $advertisement->id);
        });

        //fora da transação: a chamada ao Nominatim não pode segurar o banco
        GeocodingService::geocodeProperty($property);

        return response()->json([
            'message' => 'Propriedade criada com sucesso'
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $property = Property::whereHas('advertisement', fn ($ad) => $ad->where('status', \App\Enum\AdvertisementStatus::ACTIVE))->findOrFail($id)->makeHidden(['latitude', 'longitude', 'location_precision', 'geocoded_at', 'address', 'street', 'number', 'complement', 'postal_code']);
        return response()->json($property, 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Property $propertys)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PropertyUpdateRequest $request, string $id)
    {
        if(!PropertyService::VerifyOwner($id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        $property = Property::findorfail($id);
        $advertisement = Advertisement::findOrFail($property->advertisement_id);

        DB::transaction(function() use ($request, $property, $advertisement) {
            $data = $request->validated();
            $property->update($data);

            //status é $guarded no modelo: a atualização em massa o ignoraria em silêncio
            $advertisement->fill(array_intersect_key($data, array_flip(['title', 'description', 'city_id'])));
            if (isset($data['status'])) {
                $advertisement->status = \App\Enum\AdvertisementStatus::from($data['status']);
            }
            $advertisement->save();
        });

        //só o endereço move o imóvel no mapa; preço e descrição não geocodificam
        //address é dividida em rua/número/complemento ao salvar (Property::booted());
        //só o complemento mudar não move o ponto
        if ($property->wasChanged(['street', 'number', 'postal_code']) || $advertisement->wasChanged('city_id')) {
            GeocodingService::geocodeProperty($property);
        }

        return response()->json([
            'message' => 'Propriedade e anúncio atualizados com sucesso'
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        if(!PropertyService::VerifyOwner($id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        DB::transaction(function() use ($id) {
            $property = Property::findOrFail($id);
            $property->delete();
            Advertisement::findOrFail($property->advertisement_id)->delete();
        });

        return response()->json([
            'message' => 'Propriedade e anúncio deletados com sucesso'
        ], 200);
    }
}
