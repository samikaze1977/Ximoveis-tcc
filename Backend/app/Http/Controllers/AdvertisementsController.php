<?php

namespace App\Http\Controllers;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\BusinessType;
use App\Http\Resources\AdvertisementListingResource;
use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use App\Services\AdvertisementService;
use App\Http\Requests\Advertisement\AdvertisementStoreRequest;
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
    public function index(Request $request)
    {
        $validated = $request->validate([
            'type' => ['sometimes', Rule::enum(AdvertisementType::class)],
            'business_type' => ['sometimes', Rule::enum(BusinessType::class)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        //vitrine pública: só anúncio ativo, e as relações vêm junto para o card
        //não disparar uma consulta por linha
        $advertisements = Advertisement::query()
            ->where('status', AdvertisementStatus::ACTIVE)
            ->with(['property', 'service', 'city', 'medias'])
            ->when(
                isset($validated['type']),
                fn ($query) => $query->where('type', $validated['type'])
            )
            ->when(
                isset($validated['business_type']),
                fn ($query) => $query->whereHas(
                    'property',
                    fn ($property) => $property->where('business_type', $validated['business_type'])
                )
            )
            ->latest('id')
            ->paginate($validated['per_page'] ?? 20)
            ->withQueryString();

        return AdvertisementListingResource::collection($advertisements);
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
        ], 200);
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
