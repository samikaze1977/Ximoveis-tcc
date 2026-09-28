<?php

namespace App\Services\Proximity;

use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Decide quais imóveis ficam "perto de" algo quando o Mapbox está desligado.
 *
 * Duas fontes, combinadas: o mapa (Google Maps; OpenStreetMap sem chave ou se
 * ele falhar), para imóveis com coordenadas, e a descrição do anúncio — o que
 * o anunciante declarou. Basta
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

    /** Acima de 10 km a consulta ao mapa fica pesada; pedidos maiores são reduzidos, com aviso. */
    private const MAX_MAP_RADIUS = 10000;

    /** O Google cobra por requisição, e são uma por imóvel. */
    private const MAX_GOOGLE_CANDIDATES = 20;

    public function __construct(
        private readonly OverpassClient $overpass,
        private readonly GooglePlacesClient $google,
    ) {}

    /**
     * @param  Collection<int, \App\Models\Property>  $properties  com `advertisement` carregado
     * @param  array{keyword: string, type: string, radius: int, osm_tags?: array, name?: ?string}  $nearby
     * @return array{matches: Collection, sources: array<int, string>, label: string, notes: list<string>}
     */
    public function apply(Collection $properties, array $nearby): array
    {
        $name = $nearby['name'] ?? null;
        //nome próprio vence o catálogo: "Parque Ibirapuera" não é qualquer parque
        $category = (! $name ? NearbyCategory::resolve($nearby['keyword'], $nearby['type']) : null)
            ?? NearbyCategory::fromAi($nearby['keyword'], $nearby['osm_tags'] ?? [], $name);
        $radius = min($nearby['radius'], self::MAX_MAP_RADIUS);
        $notes = [];
        if ($nearby['radius'] > $radius) {
            $notes[] = sprintf('A distância de "%s" foi limitada a %d km (pedido: %s km).',
                $category->label, $radius / 1000, rtrim(rtrim(number_format($nearby['radius'] / 1000, 1, ',', ''), '0'), ','));
        }

        [$mapHits, $mapNote] = $this->checkOnMap($properties, $category, $radius);
        if ($mapNote) {
            $notes[] = $mapNote;
        }

        $sources = [];
        $matches = $properties->filter(function ($property) use ($category, $mapHits, &$sources) {
            $advertisementId = $property->advertisement_id;
            if (isset($mapHits[$property->id])) {
                $sources[$advertisementId] = self::SOURCE_MAP;

                return true;
            }

            $text = ($property->advertisement->title ?? '').' '.($property->advertisement->description ?? '');
            $declared = $category->isMentionedIn($text);
            if ($declared) {
                $sources[$advertisementId] = self::SOURCE_DESCRIPTION;
            }

            return $declared;
        })->values();

        return ['matches' => $matches, 'sources' => $sources, 'label' => $category->label, 'radius' => $radius, 'notes' => $notes];
    }

    /**
     * Google Maps quando há chave; OpenStreetMap sem ela ou se o Google falhar.
     *
     * @return array{0: array<int, true>, 1: ?string} ids dos imóveis confirmados no mapa e um aviso, se houver
     */
    private function checkOnMap(Collection $properties, NearbyCategory $category, int $radius): array
    {
        $located = $properties->filter(fn ($property) => self::pointOf($property) !== null);

        if ($located->isEmpty()) {
            return [[], null];
        }

        $googleNote = null;
        if ($this->google->isEnabled()) {
            if ($located->count() > self::MAX_GOOGLE_CANDIDATES) {
                $googleNote = 'Muitos imóveis para conferir no Google Maps (uma consulta por imóvel). Informe a cidade ou o preço para usá-lo.';
            } else {
                try {
                    return [$this->checkOnGoogle($located, $category, $radius), null];
                } catch (RuntimeException) {
                    $googleNote = 'O Google Maps não respondeu.';
                }
            }
        }

        [$hits, $osmNote] = $this->checkOnOpenStreetMap($located, $category, $radius);

        return [$hits, $googleNote ? trim($googleNote.' '.($osmNote ?? 'A proximidade foi conferida no OpenStreetMap.')) : $osmNote];
    }

    /** @return array<int, true> */
    private function checkOnGoogle(Collection $located, NearbyCategory $category, int $radius): array
    {
        //o texto que uma pessoa digitaria no Maps: o nome próprio, se houver
        $query = $category->osmName ?? $category->label;
        $points = $located->map(fn ($property) => self::pointOf($property))->values()->all();
        $near = $this->google->anyNear($query, $points, $radius);

        $hits = [];
        foreach ($located->values() as $index => $property) {
            if ($near[$index] ?? false) {
                $hits[$property->id] = true;
            }
        }

        return $hits;
    }

    /** @return array{0: array<int, true>, 1: ?string} */
    private function checkOnOpenStreetMap(Collection $located, NearbyCategory $category, int $radius): array
    {
        if (! $this->overpass->isEnabled()) {
            return [[], null];
        }

        if ($category->osmSelectors === []) {
            return [[], "Não consegui identificar \"{$category->label}\" no mapa: a proximidade foi conferida só pela descrição dos anúncios."];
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
                $category->osmName,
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
