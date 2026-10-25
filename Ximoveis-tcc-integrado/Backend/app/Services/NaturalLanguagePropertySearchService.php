<?php

namespace App\Services;

use App\Enum\AdvertisementStatus;
use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Services\Proximity\ProximityFilter;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NaturalLanguagePropertySearchService
{
    /** Cada critério é uma consulta ao mapa; três já cobrem "perto de X, Y e Z". */
    private const MAX_NEARBY_PLACES = 3;

    public function search(string $text): array
    {
        //v2: nearby_places em lista; o cache antigo (um critério só) não serve mais
        $key = 'ai:PropertySearchRequest:v2:' . auth()->id() . ':' . hash('sha256', $text);
        $interpretation = \Illuminate\Support\Facades\Cache::remember($key, 300, fn () => $this->interpret($text));
        //o que a IA entendeu mas a busca não sabe aplicar; os avisos do próprio
        //sistema (mapa fora do ar, raio reduzido) vão separados, em $notes
        $unsupported = $interpretation['unsupported_criteria'];
        $notes = [];
        //interpretações em cache de antes da lista traziam um único nearby_place
        $places = $interpretation['nearby_places']
            ?? (empty($interpretation['nearby_place']) ? [] : [$interpretation['nearby_place']]);

        if (count($places) === 1 && config('services.mapbox.nearby_enabled')) {
            $query = PropertyService::search($interpretation['filters'], false);
            if ($query->count() > 20) {
                throw new RuntimeException('Para pesquisar proximidade, refine a cidade, o bairro ou o preço até obter no máximo 20 imóveis.');
            }
            $candidates = $query->get();
            $matches = $candidates->filter(function ($property) use ($places) {
                if ($property->latitude === null || $property->longitude === null) {
                    return false;
                }
                $nearby = $places[0];
                $found = app(MapboxPlacesService::class)->searchNearby((float) $property->latitude, (float) $property->longitude, $nearby['keyword'], $nearby['radius'], $nearby['type']);
                return !empty($found['results']);
            });
            if ($candidates->contains(fn ($property) => $property->latitude === null)) {
                $notes[] = 'Imóveis sem coordenadas cadastradas não entram no filtro de proximidade.';
            }
            $page = max(1, (int) request('page', 1));
            $properties = new \Illuminate\Pagination\LengthAwarePaginator($matches->forPage($page, 20)->values(), $matches->count(), 20, $page);
        } elseif ($places !== []) {
            //sem Mapbox: mapa para quem tem coordenadas, e a descrição do anúncio
            //para o resto — ver ProximityFilter. "Academia até 10 km E praia
            //perto": cada critério filtra o que sobrou do anterior
            $matches = PropertyService::search($interpretation['filters'], false)->with('advertisement')->get();
            $proximity = [];
            foreach ($places as $place) {
                $filtered = app(ProximityFilter::class)->apply($matches, $place);
                $notes = array_merge($notes, $filtered['notes']);
                $proximity[] = [
                    'label' => $filtered['label'],
                    'radius' => $filtered['radius'],
                    'sources' => $filtered['sources'],
                ];
                $matches = $filtered['matches'];
                if ($matches->isEmpty()) {
                    break;
                }
            }
            $page = max(1, (int) request('page', 1));
            $matches = $matches->each->unsetRelation('advertisement');
            $properties = new \Illuminate\Pagination\LengthAwarePaginator($matches->forPage($page, 20)->values(), $matches->count(), 20, $page);
        } else {
            $properties = PropertyService::search($interpretation['filters']);
        }
        $properties->through(fn ($property) => $property->makeHidden(['latitude', 'longitude', 'location_precision', 'geocoded_at', 'address', 'street', 'number', 'complement', 'postal_code']));

        return [
            'query' => $text,
            'filters' => $interpretation['filters'],
            'nearby_places' => $places,
            //o primeiro critério, para quem consumia a resposta de antes da lista
            'nearby_place' => $places[0] ?? null,
            'proximity' => $proximity ?? [],
            'unsupported_criteria' => $unsupported,
            'notes' => $notes,
            ...$properties->toArray(),
        ];
    }

    private function interpret(string $text): array
    {
        $content = app(TextGenerator::class)->generate($this->prompt($text), true);
        $decoded = json_decode($this->cleanJson((string) $content), true);

        if (!is_array($decoded) || !is_array($decoded['filters'] ?? null) || !is_array($decoded['unsupported_criteria'] ?? [])) {
            throw new RuntimeException('O Gemini retornou uma resposta inválida para a busca.');
        }

        $result = $this->normalize($decoded);
        $result['filters'] = AiSearchResult::validateFilters($result['filters'], (new \App\Http\Requests\PropertySearchRequest())->rules());
        return $result;
    }

    private function endpoint(string $apiKey): string
    {
        $model = config('services.google_gemini.model', 'gemini-flash-latest');

        return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
    }

    private function prompt(string $text): string
    {
        $schema = json_encode([
            'filters' => [
                'min_price' => null, 'max_price' => null, 'location' => null,
                'city_id' => null, 'neighborhood' => null, 'postal_code' => null,
                'status' => null, 'business_type' => null, 'property_type' => null,
                'ambient_type' => null, 'min_area' => null, 'max_area' => null,
                'rooms' => null, 'min_rooms' => null, 'max_rooms' => null,
                'bathrooms' => null, 'min_bathrooms' => null, 'parking' => null,
                'min_parking' => null, 'construction_year' => null,
                'min_construction_year' => null, 'max_construction_year' => null,
                'floor' => null, 'min_guest_capacity' => null,
                'max_price_condominium' => null, 'amenities' => [],
            ],
            'nearby_places' => [
                [
                    'keyword' => 'academia',
                    'type' => 'gym',
                    'radius' => 10000,
                    'osm_tags' => [['key' => 'leisure', 'value' => 'fitness_centre']],
                    'name' => null,
                ],
                [
                    'keyword' => 'praia',
                    'type' => 'beach',
                    'radius' => 1000,
                    'osm_tags' => [['key' => 'natural', 'value' => 'beach']],
                    'name' => null,
                ],
            ],
            'unsupported_criteria' => [],
        ], JSON_UNESCAPED_UNICODE);

        return "Você é um extrator de filtros para busca de imóveis. Analise o texto em português e responda SOMENTE com JSON válido no formato abaixo. Não invente valores. Use null para filtros não mencionados e uma lista vazia para amenities e unsupported_criteria. Converta valores monetários em números sem símbolo de moeda ou separador de milhar. Quando o texto mencionar proximidade de um lugar como 'perto de uma escola', 'próximo ao supermercado' ou 'a 500 metros de um hospital', extraia isso em 'nearby_places': um item por lugar, com keyword, type e radius em metros (use 1000 quando a distância não for dita). Se houver vários lugares, todos entram na lista (ex.: 'com academia em até 10 km e praia perto' → dois itens: academia com radius 10000 e praia com radius 1000). Nunca coloque um critério de proximidade em unsupported_criteria. Pode ser qualquer tipo de lugar. Em 'osm_tags' informe as etiquetas do OpenStreetMap que identificam esse tipo de lugar (ex.: posto de gasolina → amenity=fuel; cemitério → landuse=cemetery; pet shop → shop=pet; lago → natural=water). Se for um lugar com nome próprio (ex.: 'perto do Shopping Iguatemi', 'ao lado do Parque Ibirapuera'), coloque o nome em 'name'; senão, name=null. Sem proximidade no texto, nearby_places=[]. Valores permitidos: status ["
            .implode(', ', array_column(AdvertisementStatus::cases(), 'value'))."], business_type ["
            .implode(', ', array_column(BusinessType::cases(), 'value'))."], property_type ["
            .implode(', ', array_column(PropertyType::cases(), 'value'))."], ambient_type ["
            .implode(', ', array_column(AmbientType::cases(), 'value'))."]. Exemplo de estrutura: {$schema}. Texto do usuário: {$text}";
    }

    private function cleanJson(string $content): string
    {
        return preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($content)) ?? trim($content);
    }

    private function normalize(array $data): array
    {
        $filters = array_filter($data['filters'] ?? [], static fn ($value) => $value !== null && $value !== [] && $value !== '');
        $allowed = [
            'min_price', 'max_price', 'location', 'city_id', 'neighborhood', 'postal_code',
            'status', 'business_type', 'property_type', 'ambient_type', 'min_area', 'max_area',
            'rooms', 'min_rooms', 'max_rooms', 'bathrooms', 'min_bathrooms', 'parking',
            'min_parking', 'construction_year', 'min_construction_year', 'max_construction_year',
            'floor', 'min_guest_capacity', 'max_price_condominium', 'amenities',
        ];

        $filters = array_intersect_key($filters, array_flip($allowed));
        $filters['amenities'] = $filters['amenities'] ?? [];

        foreach ([
            'status' => AdvertisementStatus::cases(),
            'business_type' => BusinessType::cases(),
            'property_type' => PropertyType::cases(),
            'ambient_type' => AmbientType::cases(),
        ] as $field => $cases) {
            if (isset($filters[$field]) && !in_array($filters[$field], array_column($cases, 'value'), true)) {
                unset($filters[$field]);
            }
        }

        $filters['amenities'] = array_values(array_intersect(
            is_array($filters['amenities']) ? $filters['amenities'] : [],
            array_column(\App\Enum\Amenities::cases(), 'value')
        ));

        //lista (atual) ou objeto único (formato anterior, que a IA ainda pode devolver)
        $raw = $data['nearby_places'] ?? (isset($data['nearby_place']) ? [$data['nearby_place']] : []);
        if (!is_array($raw)) {
            throw new RuntimeException('Não foi possível interpretar a proximidade. Reformule a busca.');
        }

        $nearbyPlaces = [];
        foreach (array_slice(array_values(array_filter($raw, fn ($place) => $place !== null)), 0, self::MAX_NEARBY_PLACES) as $place) {
            $normalized = $this->normalizeNearbyPlace($place);
            if ($normalized !== null) {
                $nearbyPlaces[] = $normalized;
            }
        }

        return [
            'filters' => $filters,
            'nearby_places' => $nearbyPlaces,
            'nearby_place' => $nearbyPlaces[0] ?? null,
            'unsupported_criteria' => array_values(array_filter($data['unsupported_criteria'] ?? [], 'is_string')),
        ];
    }

    private function normalizeNearbyPlace(mixed $place): ?array
    {
        if (!is_array($place) || !is_string($place['keyword'] ?? '') || !is_string($place['type'] ?? '') || !is_numeric($place['radius'] ?? 1000)) {
            throw new RuntimeException('Não foi possível interpretar a proximidade. Reformule a busca.');
        }

        $keyword = trim((string) ($place['keyword'] ?? ''));
        if ($keyword === '') {
            return null;
        }

        return [
            'keyword' => $keyword,
            'type' => (string) ($place['type'] ?? ''),
            'radius' => min(50000, max(1, (int) ($place['radius'] ?? 1000))),
            //validados em NearbyCategory::fromAi antes de irem ao mapa
            'osm_tags' => is_array($place['osm_tags'] ?? null) ? $place['osm_tags'] : [],
            'name' => is_string($place['name'] ?? null) ? $place['name'] : null,
        ];
    }

    private function filterByNearbyPlace($properties, array $nearbyPlace)
    {
        $keyword = trim((string) ($nearbyPlace['keyword'] ?? ''));
        $type = trim((string) ($nearbyPlace['type'] ?? ''));
        $radius = (int) ($nearbyPlace['radius'] ?? 1000);

        if ($keyword === '') {
            return $properties;
        }

        $filtered = collect($properties->items())->filter(function ($property) use ($keyword, $type, $radius) {
            if ($property->latitude === null || $property->longitude === null) {
                return false;
            }

            $latitude = (float) $property->latitude;
            $longitude = (float) $property->longitude;

            $places = app(MapboxPlacesService::class)->searchNearby(
                latitude: $latitude,
                longitude: $longitude,
                keyword: strtolower($keyword),
                radius: $radius,
                type: $type !== '' ? $type : null,
                maxResults: 5,
            );

            return !empty($places['results']);
        })->values();

        return $properties->setCollection($filtered);
    }
}
