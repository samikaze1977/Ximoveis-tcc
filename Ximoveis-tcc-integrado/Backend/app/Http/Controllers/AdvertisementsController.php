<?php

namespace App\Http\Controllers;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Http\Resources\AdvertisementDetailResource;
use App\Http\Resources\AdvertisementListingResource;
use App\Http\Resources\AdvertisementOwnerResource;
use App\Models\Advertisement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use App\Services\AdvertisementService;
use App\Http\Requests\AdvertisementStoreRequest;
use App\Http\Requests\AdvertisementUpdateRequest;
use App\Services\UserService;

class AdvertisementsController extends Controller
{
    public function generateDescription(\App\Http\Requests\AdvertisementGenerateDescriptionRequest $request)
    {
        try {
            return response()->json(['description' => \App\Services\AdvertisementDescriptionService::generateDescription($request->validated())]);
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => 'Não foi possível gerar a descrição agora. Tente novamente mais tarde.', 'error' => 'ai_unavailable'], 503);
        }
    }

    public function getAllFromUser(string $id)
    {
        return $this->userAdvertisements($id);
    }

    public function getAllPropertiesFromUser(string $id)
    {
        return $this->userAdvertisements($id, AdvertisementType::PROPERTY);
    }

    public function getAllServicesFromUser(string $id)
    {
        return $this->userAdvertisements($id, AdvertisementType::SERVICE);
    }

    private function userAdvertisements(string $id, ?AdvertisementType $type = null)
    {
        return AdvertisementListingResource::collection(Advertisement::query()
            ->where('created_by', $id)->where('status', AdvertisementStatus::ACTIVE)
            ->when($type, fn ($query) => $query->where('type', $type))
            ->with(['property', 'service', 'city', 'medias'])->latest('id')->paginate(20));
    }

    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->except(['index', 'show', 'getAllFromUser', 'getAllPropertiesFromUser', 'getAllServicesFromUser']);
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'type' => ['sometimes', Rule::enum(AdvertisementType::class)],
            'business_type' => ['sometimes', Rule::enum(BusinessType::class)],
            'q' => ['sometimes', 'nullable', 'string', 'max:120'],
            'property_type' => ['sometimes', Rule::enum(PropertyType::class)],
            //o filtro de quartos é um piso ("3+"), não um número exato: quem
            //procura três quartos aceita quatro
            'rooms' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'min_price' => ['sometimes', 'numeric', 'min:0'],
            //'gte' reprova quando o outro campo não vem, e um teto sozinho
            //('até R$ 300 mil') é um filtro legítimo: a comparação só entra em
            //cena quando os dois lados existem
            'max_price' => ['sometimes', 'numeric', 'min:0', Rule::when($request->has('min_price'), ['gte:min_price'])],
            'category' => ['sometimes', 'string', 'max:60'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        //vitrine pública: só anúncio ativo, e as relações vêm junto para o card
        //não disparar uma consulta por linha
        $advertisements = Advertisement::query()
            ->where('status', AdvertisementStatus::ACTIVE)
            ->with(['property', 'service', 'city', 'medias'])
            //rota aberta: o guard padrão não enxerga o token, e sem pedir o do
            //sanctum o coração voltaria vazio mesmo para quem já favoritou
            ->withIsFavoritedBy($request->user('sanctum'))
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
            ->search($validated['q'] ?? null)
            ->when(
                isset($validated['property_type']),
                fn ($query) => $query->whereHas(
                    'property',
                    fn ($property) => $property->where('property_type', $validated['property_type'])
                )
            )
            ->when(
                isset($validated['rooms']),
                fn ($query) => $query->whereHas(
                    'property',
                    fn ($property) => $property->where('rooms', '>=', $validated['rooms'])
                )
            )
            ->priceBetween(
                isset($validated['min_price']) ? (float) $validated['min_price'] : null,
                isset($validated['max_price']) ? (float) $validated['max_price'] : null
            )
            ->when(
                isset($validated['category']),
                fn ($query) => $query->whereHas(
                    'service',
                    fn ($service) => $service->where('category', $validated['category'])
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
            ->withIsFavoritedBy($request->user())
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
        $viewer = $request->user('sanctum');

        $advertisement = Advertisement::with(['property', 'service', 'city', 'medias', 'creator'])
            ->withIsFavoritedBy($viewer)
            ->findOrFail($id);

        //pausado ou encerrado sai do ar: a vitrine já o escondia, mas a URL
        //direta seguia respondendo para qualquer um. 404 e não 403, para a rota
        //não confirmar a quem não pode ver que o anúncio existe
        if (! self::isVisibleTo($advertisement, $viewer)) {
            return response()->json([
                'message' => 'Anúncio não encontrado'
            ], 404);
        }

        return new AdvertisementDetailResource($advertisement);
    }

    /**
     * Anúncio no ar é público. Fora do ar, só o dono — que chega a ele pelo
     * "Ver detalhes" de "Meus anúncios" — e a administração o enxergam.
     */
    private static function isVisibleTo(Advertisement $advertisement, ?User $viewer): bool
    {
        if ($advertisement->status === AdvertisementStatus::ACTIVE) {
            return true;
        }

        if ($viewer === null) {
            return false;
        }

        return $viewer->id === $advertisement->created_by || UserService::isAdmin($viewer);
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
