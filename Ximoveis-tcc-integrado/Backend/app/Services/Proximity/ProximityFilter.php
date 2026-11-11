<?php

namespace App\Services\Proximity;

use Illuminate\Support\Collection;
use RuntimeException;
use App\Services\HereMapsClient;

/**
 * Decide quais imóveis ficam "perto de" algo usando HERE e, se necessário,
 * as informações declaradas na descrição do anúncio.
 *
 * A fonte vai junto de cada resultado para a tela distinguir a confirmação
 * no mapa de uma afirmação feita pelo anunciante.
 */
class ProximityFilter
{
    public const SOURCE_MAP = 'map';

    public const SOURCE_DESCRIPTION = 'description';

    /** Acima de 10 km os pedidos são reduzidos, com aviso. */
    private const MAX_MAP_RADIUS = 10000;

    /** A HERE recebe uma consulta por imóvel candidato. */
    private const MAX_MAP_CANDIDATES = 20;

    public function __construct(
        private readonly HereMapsClient $here,
    ) {}

    /**
     * @param  Collection<int, \App\Models\Property>  $properties  com `advertisement` carregado
     * @param  array{keyword: string, type: string, radius: int, osm_tags?: array, name?: ?string}  $nearby
     * @return array{matches: Collection, sources: array<int, string>, label: string, notes: list<string>}
     */
    public function apply(Collection $properties, array $nearby): array
    {
        $name = $nearby['name'] ?? null;
        //nome próprio vence a categoria: "Parque Ibirapuera" não é qualquer parque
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
     * HERE para imóveis com coordenadas.
     *
     * @return array{0: array<int, true>, 1: ?string} ids dos imóveis confirmados no mapa e um aviso, se houver
     */
    private function checkOnMap(Collection $properties, NearbyCategory $category, int $radius): array
    {
        $located = $properties->filter(fn ($property) => self::pointOf($property) !== null);

        if ($located->isEmpty()) {
            return [[], null];
        }

        if (! $this->here->isEnabled()) {
            return [[], 'HERE não configurada; a proximidade foi conferida só pela descrição dos anúncios.'];
        }

        if ($located->count() > self::MAX_MAP_CANDIDATES) {
            return [[], 'Muitos imóveis para conferir na HERE. Informe a cidade ou o preço para usar o mapa.'];
        }

        $query = $category->placeName ?? $category->label;
        $points = $located->map(fn ($property) => self::pointOf($property))->values()->all();
        try {
            $near = $this->here->anyNearby($query, $points, $radius);
        } catch (RuntimeException) {
            return [[], 'A HERE não respondeu; a proximidade foi conferida só pela descrição dos anúncios.'];
        }

        $hits = [];
        foreach ($located->values() as $index => $property) {
            if ($near[$index] ?? false) {
                $hits[$property->id] = true;
            }
        }

        return [$hits, null];
    }

    /** @return array{0: float, 1: float}|null [latitude, longitude] */
    private static function pointOf($property): ?array
    {
        if (! is_numeric($property->latitude) || ! is_numeric($property->longitude)) {
            return null;
        }

        return [(float) $property->latitude, (float) $property->longitude];
    }
}
