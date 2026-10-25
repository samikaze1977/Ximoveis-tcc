<?php

namespace App\Http\Controllers;

use App\Enum\AdvertisementStatus;
use App\Http\Resources\AdvertisementListingResource;
use App\Models\Advertisement;
use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/**
 * Favoritos da conta autenticada.
 *
 * Todas as rotas exigem token: o favorito é um vínculo com uma conta, então não
 * existe favoritar como visitante — o dono do favorito sai sempre do token, e
 * nunca de um id vindo do corpo da requisição.
 *
 * O anúncio é a chave em todos os verbos, e não a linha de `favorites`: quem
 * clica no coração tem em mãos o id do anúncio, e o índice único (user_id,
 * advertisement_id) garante que esse par identifica no máximo um favorito.
 */
class FavoritesController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token']);
    }

    /**
     * Anúncios salvos pela conta, do favorito mais recente para o mais antigo.
     *
     * Só o que está no ar entra. Pausado ou encerrado, o anúncio fica fora do
     * ar para todos menos o dono — a página de detalhe responde 404 —, e um
     * card aqui levaria justamente a esse "não encontrado". O favorito não é
     * apagado: se o dono reativar o anúncio, ele volta à lista sozinho.
     * Anúncio excluído sai de vez — a chave estrangeira apaga o favorito junto.
     */
    public function index(Request $request)
    {
        $advertisements = $request->user()
            ->favoriteAdvertisements()
            ->where('advertisements.status', AdvertisementStatus::ACTIVE)
            ->with(['property', 'service', 'city', 'medias'])
            //redundante por definição aqui, mas é o mesmo campo que o card lê
            //em toda vitrine: sem ele o coração desta página nasceria vazio
            ->withIsFavoritedBy($request->user())
            ->orderByDesc('favorites.created_at')
            ->orderByDesc('favorites.id')
            ->get();

        return AdvertisementListingResource::collection($advertisements);
    }

    /**
     * Salva o anúncio na conta.
     *
     * firstOrCreate em vez de create: o botão é um interruptor, e o segundo
     * clique de uma conexão instável não pode virar erro de chave duplicada.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            //só anúncio no ar: fora dele o anúncio não aparece para ninguém além
            //do dono, e favoritá-lo seria salvar algo que a lista não mostra
            'advertisement_id' => [
                'required',
                'integer',
                Rule::exists('advertisements', 'id')->where('status', AdvertisementStatus::ACTIVE->value),
            ],
        ]);

        Favorite::firstOrCreate([
            'user_id' => $request->user()->id,
            'advertisement_id' => $validated['advertisement_id'],
        ]);

        return response()->json([
            'message' => 'Anúncio salvo nos favoritos',
            'favorited' => true,
        ], 201);
    }

    /**
     * Remove o anúncio dos favoritos da conta.
     *
     * Desfavoritar o que não estava salvo responde 200 do mesmo jeito: o estado
     * pedido pelo cliente é o que vale, e ele já é esse.
     */
    public function destroy(Request $request, Advertisement $advertisement)
    {
        Favorite::where('user_id', $request->user()->id)
            ->where('advertisement_id', $advertisement->id)
            ->delete();

        return response()->json([
            'message' => 'Anúncio removido dos favoritos',
            'favorited' => false,
        ], 200);
    }
}
