<?php

namespace App\Services\Proximity;

use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Decide quais imóveis ficam "perto de" algo quando o Mapbox está desligado.
 *
 * Duas fontes, combinadas: o mapa (OpenStreetMap), para imóveis com
 * coordenadas, e a descrição do anúncio — o que o anunciante declarou. Basta
 * uma delas confirmar. A fonte vai junto de cada resultado, para a tela dizer
 * "confirmado no mapa" ou "segundo o anunciante": a segunda é uma afirmação de
 * quem anuncia, não uma verificação.
 */
class ProximityFilter
{
    public const SOURCE_MAP = 'map';

    public const SOURCE_DESCRIPTION = 'description';

    /** Acima disso a consulta ao mapa fica lenta e pesada para o serviço público. */
    private const MAX_MAP_CANDIDATES = 50;

    public function __construct(private readonly OverpassClient $overpass) {}

    /**
     * @param  Collection<int, \App\Models\Property>  $properties  com `advertisement` carregado
     * @param  array{keyword: string, type: string, radius: int}  $nearby
     * @return array{matches: Collection, sources: array<int, string>, label: string, notes: list<string>}
     */
    public function apply(Collection $properties, array $nearby): array
    {
        $category = NearbyCategory::resolve($nearby['keyword'], $nearby['type']);
        $radius = $nearby['radius'];
        $label = $category?->label ?? $nearby['keyword'];
        $notes = [];

        $mapHits = [];
        if ($category === null) {
            $notes[] = "Não sei localizar \"{$nearby['keyword']}\" no mapa: a proximidade foi conferida só pela descrição dos anúncios.";
        } else {
            [$mapHits, $mapNote] = $this->checkOnMap($properties, $category, $radius);
            if ($mapNote) {
                $notes[] = $mapNote;
            }
        }

        $sources = [];
        $matches = $properties->filter(function ($property) use ($category, $nearby, $mapHits, &$sources) {
            $advertisementId = $property->advertisement_id;
            if (isset($mapHits[$property->id])) {
                $sources[$advertisementId] = self::SOURCE_MAP;

                return true;
            }

            $text = ($property->advertisement->title ?? '').' '.($property->advertisement->description ?? '');
            $declared = $category
                ? $category->isMentionedIn($text)
                : NearbyCategory::mentions($text, [$nearby['keyword'], $nearby['keyword'].'s']);
            if ($declared) {
                $sources[$advertisementId] = self::SOURCE_DESCRIPTION;
            }

            return $declared;
        })->values();

        return ['matches' => $matches, 'sources' => $sources, 'label' => $label, 'notes' => $notes];
    }

    /** @return array{0: array<int, true>, 1: ?string} ids dos imóveis confirmados no mapa e um aviso, se houver */
    private function checkOnMap(Collection $properties, NearbyCategory $category, int $radius): array
    {
        $located = $properties->filter(fn ($property) => self::pointOf($property) !== null);

        if ($located->isEmpty() || ! $this->overpass->isEnabled()) {
            return [[], null];
        }

        if ($located->count() > self::MAX_MAP_CANDIDATES) {
            return [[], 'Muitos imóveis para conferir no mapa: a proximidade foi conferida pela descrição. Informe a cidade ou o preço para usar o mapa.'];
        }

        try {
            $places = $this->overpass->placesNear(
                $category->osmSelectors,
                $located->map(fn ($property) => self::pointOf($property))->values()->all(),
                $radius,
                $category->needsShape,
            );
        } catch (RuntimeException) {
            return [[], 'O mapa (OpenStreetMap) não respondeu: a proximidade foi conferida só pela descrição dos anúncios.'];
        }

        $hits = [];
        foreach ($located as $property) {
            $point = self::pointOf($property);
            foreach ($places as $place) {
                if (Geo::distanceToPath($point, $place) <= $radius) {
                    $hits[$property->id] = true;
                    break;
                }
            }
        }

        return [$hits, null];
    }

    /** @return array{0: float, 1: float}|null [latitude, longitude] */
    private static function pointOf($property): ?array
    {
        $coordinates = $property->coordinates;

        if (! is_array($coordinates) || count($coordinates) < 2 || ! is_numeric($coordinates[0]) || ! is_numeric($coordinates[1])) {
            return null;
        }

        return [(float) $coordinates[0], (float) $coordinates[1]];
    }
}
