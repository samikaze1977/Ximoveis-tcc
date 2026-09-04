<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyUpdateRequest;
use App\Models\Property;
use DB;
use Illuminate\Http\Request;
use App\Http\Requests\PropertyStoreRequest;
use App\Services\PropertyService;
use App\Models\Advertisement;
use Illuminate\Routing\Controller;

class PropertiesController extends Controller
{

    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->except(['index', 'show']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $properties = Property::paginate(20);
        return response()->json($properties, 200);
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
        DB::transaction(function() use ($request) {
            $advertisement = propertyService::prepareAdvertisement($request);
            $property = propertyService::prepareProperty($request, $advertisement->id);    
        });
        //$property->save();

        return response()->json([
            'message' => 'Propriedade criada com sucesso'
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $property = Property::findorfail($id);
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
        $advertisement = Advertisement::findorfail($request->advertisement_id);

        DB::transaction(function() use ($request, $property, $advertisement) {
            $property->update($request->validated());
            $advertisement->update($request->validated());
        });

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
