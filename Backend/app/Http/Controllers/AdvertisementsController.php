<?php

namespace App\Http\Controllers;

use App\Enum\AdvertisementType;
use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Services\AdvertisementService;
use App\Http\Requests\AdvertisementStoreRequest;
use App\Http\Requests\AdvertisementUpdateRequest;
use App\Services\UserService;

class AdvertisementsController extends Controller
{

    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->except(['index', 'show']);
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $advertisements = Advertisement::all()->paginate(20);
        return response()->json($advertisements, 200);
    }

    public function getAllFromUser(string $id){
        if(!UserService::isAdminOrOwner($id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        $advertisements = Advertisement::where('created_by', auth()->user()->id)->paginate(30);

        return $advertisements;
    }

    public function getAllPropertiesFromUser(string $id){
        if(!UserService::isAdminOrOwner($id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        $advertisements = Advertisement::where([
            ['created_by', auth()->user()->id],
            ['type', AdvertisementType::PROPERTY->value]
        ])->paginate(30);

        return $advertisements;
    }

    public function getAllServicesFromUser(string $id){
        if(!UserService::isAdminOrOwner($id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        $advertisements = Advertisement::where([
            ['created_by', auth()->user()->id],
            ['type', AdvertisementType::SERVICE->value]
        ])->paginate(30);

        return $advertisements;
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
    public function store(AdvertisementStoreRequest $request)
    {
        AdvertisementService::prepareAdvertisement($request)->save();

        return response()->json([
            'message' => 'Anúncio criado com sucesso'
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $advertisement = Advertisement::findorfail($id);
        return response()->json($advertisement, 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Advertisement $advertisements)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AdvertisementUpdateRequest $request, string $id)
    {
        $advertisement = Advertisement::findorfail($id);

        if(UserService::isAdminOrOwner($advertisement->user_id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        $advertisement->update($request->validated());

        return response()->json([
            'message' => 'Anúncio atualizado com sucesso'
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $advertisement = Advertisement::findOrFail($id);

        if(!UserService::isAdminOrOwner($advertisement->user_id)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        $advertisement->delete();

        return response()->json([
            'message' => 'Anúncio deletado com sucesso'
        ], 200);
    }
}
