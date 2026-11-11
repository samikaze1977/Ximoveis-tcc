<?php

namespace App\Http\Controllers;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Http\Resources\AdvertisementListingResource;
use App\Http\Resources\MapPointResource;
use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Página "Mapa": todos os imóveis anunciados no Brasil.
 *
 * São dois passos para o mapa não travar: primeiro uma lista leve com só os
 * pontos (points); depois, quando alguém clica num pin, o resumo daquele
 * anúncio (summaries).
 */
class MapController extends Controller
{
    /** Quantos resumos cabem num pedido: a lista de anúncios no mesmo ponto. */
    public const MAX_SUMMARIES = 50;

    /** GET /api/map/points — todos os imóveis ativos que têm coordenadas. */
    public function points()
    {
        //consulta direta, sem montar models: com milhares de linhas, criar um
        //objeto Eloquent por anúncio custaria mais do que a própria consulta
        $points = DB::table('advertisements')
            ->join('properties', 'properties.advertisement_id', '=', 'advertisements.id')
            ->where('advertisements.status', AdvertisementStatus::ACTIVE->value)
            ->where('advertisements.type', AdvertisementType::PROPERTY->value)
            ->whereNotNull('properties.latitude')
            ->whereNotNull('properties.longitude')
            //carga manual ou geocodificação ruim: fora da faixa, ou (0, 0) no oceano, não é imóvel
            ->whereBetween('properties.latitude', [-90, 90])
            ->whereBetween('properties.longitude', [-180, 180])
            ->whereRaw('NOT (properties.latitude = 0 AND properties.longitude = 0)')
            ->orderBy('advertisements.id')
            ->get([
                'advertisements.id',
                'properties.latitude',
                'properties.longitude',
                'properties.price',
                'properties.location_precision',
            ]);

        return MapPointResource::collection($points);
    }

    /**
     * GET /api/map/summaries?ids=1,2,3 — o card de prévia de um pin, ou a
     * lista dos anúncios que caem no mesmo ponto. Mesmo formato do card da
     * vitrine (AdvertisementListingResource).
     */
    public function summaries(Request $request)
    {
        $request->validate([
            'ids' => ['required', 'string', 'regex:/^\d+(,\d+)*$/'],
        ], [
            'ids.regex' => 'Informe os ids separados por vírgula',
        ]);

        $ids = array_unique(array_map('intval', explode(',', $request->query('ids'))));

        if (count($ids) > self::MAX_SUMMARIES) {
            return response()->json(['message' => 'No máximo '.self::MAX_SUMMARIES.' anúncios por vez'], 422);
        }

        //anúncio pausado ou encerrado não aparece, mesmo pedido pelo id
        $advertisements = Advertisement::query()
            ->where('status', AdvertisementStatus::ACTIVE)
            ->where('type', AdvertisementType::PROPERTY)
            ->whereIn('id', $ids)
            ->with(['property', 'city', 'medias'])
            ->orderBy('id')
            ->get();

        return AdvertisementListingResource::collection($advertisements);
    }
}
