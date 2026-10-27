<?php

namespace App\Http\Resources;

use App\Enum\LocationPrecision;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Um pin do mapa: só o necessário para desenhar o ponto. Foto, título e o
 * resto vêm depois, pelo resumo, e só de quem o usuário clicar.
 *
 * As coordenadas saem arredondadas para 3 casas (cerca de 100 m): a lista
 * entrega o país inteiro numa requisição só, e o ponto exato fica só na
 * página de detalhes de cada anúncio.
 */
class MapPointResource extends JsonResource
{
    /** Casas decimais das coordenadas no mapa: 0,001° ≈ 111 m. */
    public const COORDINATE_DECIMALS = 3;

    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'lat' => round((float) $this->latitude, self::COORDINATE_DECIMALS),
            'lng' => round((float) $this->longitude, self::COORDINATE_DECIMALS),
            'price' => (float) $this->price,
            //centro do CEP ou da cidade: a prévia avisa que o ponto é aproximado
            'approximate' => in_array($this->location_precision, [LocationPrecision::CEP->value, LocationPrecision::CIDADE->value], true),
        ];
    }
}
