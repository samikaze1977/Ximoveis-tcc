<?php

namespace App\Http\Controllers;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\BusinessType;
use App\Http\Resources\AdvertisementDetailResource;
use App\Http\Resources\AdvertisementListingResource;
use App\Http\Resources\AdvertisementOwnerResource;
use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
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
     * Anúncios da conta autenticada, para a página "Meus anúncios".
     *
     * Diferente da vitrine, aqui entram todas as situações — pausado, encerrado
     * — porque o dono precisa enxergar e editar o que não está publicado.
     */
    public function mine(Request $request)
    {
        $advertisements = Advertisement::query()
            ->where('created_by', $request->user()->id)
            ->with(['property', 'service', 'city', 'medias'])
            ->latest('id')
            ->get();

        return AdvertisementOwnerResource::collection($advertisements);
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
        $advertisement = AdvertisementService::createFromRequest($request);

        $advertisement->load(['property', 'service', 'city', 'medias']);

        return response()->json([
            'message' => 'Anúncio criado com sucesso',
            'advertisement' => new AdvertisementListingResource($advertisement),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id)
    {
        $advertisement = Advertisement::with(['property', 'service', 'city', 'medias', 'creator'])
            ->findOrFail($id);

        return new AdvertisementDetailResource($advertisement);
    }

    /**
     * Dados para o formulário de edição.
     *
     * Rota própria, e não um formato alternativo de show(): a página pública e
     * o formulário pedem coisas diferentes, e separá-las deixa a recusa
     * explícita — 403 para quem não é dono, em vez de o cliente ter de deduzir
     * a permissão pelo formato da resposta.
     */
    public function edit(string $id)
    {
        $advertisement = Advertisement::with(['property', 'service', 'city', 'medias'])->findOrFail($id);

        if (!UserService::isAdminOrOwner($advertisement->created_by)) {
            return response()->json([
                'message' => 'Este anúncio não pertence à sua conta'
            ], 403);
        }

        return new AdvertisementOwnerResource($advertisement);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AdvertisementUpdateRequest $request, string $id)
    {
        $advertisement = Advertisement::with(['property', 'service', 'medias'])->findOrFail($id);

        //a coluna do dono é created_by; user_id não existe em advertisements, e
        //a negação estava invertida — quem passava era justamente quem não podia
        if(!UserService::isAdminOrOwner($advertisement->created_by)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        AdvertisementService::updateFromRequest($request, $advertisement);

        $advertisement->load(['property', 'service', 'city', 'medias']);

        return response()->json([
            'message' => 'Anúncio atualizado com sucesso',
            'advertisement' => new AdvertisementOwnerResource($advertisement),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $advertisement = Advertisement::with(['property', 'service', 'medias'])->findOrFail($id);

        if(!UserService::isAdminOrOwner($advertisement->created_by)){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        //apaga também detalhe, fotos e os arquivos no disco
        AdvertisementService::deleteAdvertisement($advertisement);

        return response()->json([
            'message' => 'Anúncio deletado com sucesso'
        ], 200);
    }
}
