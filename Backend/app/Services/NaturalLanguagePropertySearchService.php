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
    public function search(string $text): array
    {
        $key = 'ai:PropertySearchRequest:' . auth()->id() . ':' . hash('sha256', $text);
        $interpretation = \Illuminate\Support\Facades\Cache::remember($key, 300, fn () => $this->interpret($text));
        $warnings = $interpretation['unsupported_criteria'];
        if (!empty($interpretation['nearby_place']) && config('services.mapbox.nearby_enabled')) {
            $query = PropertyService::search($interpretation['filters'], false);
            if ($query->count() > 20) {
                throw new RuntimeException('Para pesquisar proximidade, refine a cidade, o bairro ou o preço até obter no máximo 20 imóveis.');
            }
            $candidates = $query->get();
            $matches = $candidates->filter(function ($property) use ($interpretation) {
                $coordinates = $property->coordinates;
                if (!is_array($coordinates) || count($coordinates) < 2) {
                    return false;
                }
                $nearby = $interpretation['nearby_place'];
                $places = app(MapboxPlacesService::class)->searchNearby((float) $coordinates[0], (float) $coordinates[1], $nearby['keyword'], $nearby['radius'], $nearby['type']);
                return !empty($places['results']);
            });
            if ($candidates->contains(fn ($property) => !is_array($property->coordinates))) {
                $warnings[] = 'Imóveis sem coordenadas cadastradas não entram no filtro de proximidade.';
            }
            $page = max(1, (int) request('page', 1));
            $properties = new \Illuminate\Pagination\LengthAwarePaginator($matches->forPage($page, 20)->values(), $matches->count(), 20, $page);
        } elseif (!empty($interpretation['nearby_place'])) {
            //sem Mapbox: mapa do OpenStreetMap para quem tem coordenadas, e a
            //descrição do anúncio para o resto — ver ProximityFilter
            $candidates = PropertyService::search($interpretation['filters'], false)->with('advertisement')->get();
            $filtered = app(ProximityFilter::class)->apply($candidates, $interpretation['nearby_place']);
            $warnings = array_merge($warnings, $filtered['notes']);
            $proximity = [
                'label' => $filtered['label'],
                'radius' => $filtered['radius'],
                'sources' => $filtered['sources'],
            ];
            $page = max(1, (int) request('page', 1));
            $matches = $filtered['matches']->each->unsetRelation('advertisement');
            $properties = new \Illuminate\Pagination\LengthAwarePaginator($matches->forPage($page, 20)->values(), $matches->count(), 20, $page);
        } else {
            $properties = PropertyService::search($interpretation['filters']);
        }
        $properties->through(fn ($property) => $property->makeHidden(['coordinates', 'address', 'postal_code']));

        return [
            'query' => $text,
            'filters' => $interpretation['filters'],
            'nearby_place' => $interpretation['nearby_place'] ?? null,
            'proximity' => $proximity ?? null,
            'unsupported_criteria' => $warnings,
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
            'nearby_place' => [
                'keyword' => 'posto de gasolina',
                'type' => 'gas_station',
                'radius' => 1000,
                'osm_tags' => [['key' => 'amenity', 'value' => 'fuel']],
                'name' => null,
            ],
            'unsupported_criteria' => [],
        ], JSON_UNESCAPED_UNICODE);

        return "Você é um extrator de filtros para busca de imóveis. Analise o texto em português e responda SOMENTE com JSON válido no formato abaixo. Não invente valores. Use null para filtros não mencionados e uma lista vazia para amenities e unsupported_criteria. Converta valores monetários em números sem símbolo de moeda ou separador de milhar. Quando o texto mencionar proximidade de um estabelecimento como 'perto de uma escola', 'próximo ao supermercado' ou 'a 500 metros de um hospital', extraia isso em 'nearby_place' com keyword, type e radius. Pode ser qualquer tipo de lugar. Em 'osm_tags' informe as etiquetas do OpenStreetMap que identificam esse tipo de lugar (ex.: posto de gasolina → amenity=fuel; cemitério → landuse=cemetery; pet shop → shop=pet; lago → natural=water). Se for um lugar com nome próprio (ex.: 'perto do Shopping Iguatemi', 'ao lado do Parque Ibirapuera'), coloque o nome em 'name'; senão, name=null. Sem proximidade no texto, nearby_place=null. Valores permitidos: status ["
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

        $nearbyPlace = $data['nearby_place'] ?? null;
        if ($nearbyPlace !== null && !is_array($nearbyPlace)) {
            throw new RuntimeException('Não foi possível interpretar a proximidade. Reformule a busca.');
        }

        if (is_array($nearbyPlace)) {
            if (!is_string($nearbyPlace['keyword'] ?? '') || !is_string($nearbyPlace['type'] ?? '') || !is_numeric($nearbyPlace['radius'] ?? 1000)) {
                throw new RuntimeException('Não foi possível interpretar a proximidade. Reformule a busca.');
            }
            $nearbyPlace = [
                'keyword' => (string) ($nearbyPlace['keyword'] ?? ''),
                'type' => (string) ($nearbyPlace['type'] ?? ''),
                'radius' => min(50000, max(1, (int) ($nearbyPlace['radius'] ?? 1000))),
                //validados em NearbyCategory::fromAi antes de irem ao mapa
                'osm_tags' => is_array($nearbyPlace['osm_tags'] ?? null) ? $nearbyPlace['osm_tags'] : [],
                'name' => is_string($nearbyPlace['name'] ?? null) ? $nearbyPlace['name'] : null,
            ];

            if ($nearbyPlace['keyword'] === '') {
                $nearbyPlace = null;
            }
        }

        return [
            'filters' => $filters,
            'nearby_place' => $nearbyPlace,
            'unsupported_criteria' => array_values(array_filter($data['unsupported_criteria'] ?? [], 'is_string')),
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
            $coordinates = $property->coordinates ?? null;

            if (!is_array($coordinates) || count($coordinates) < 2) {
                return false;
            }

            $latitude = (float) $coordinates[0];
            $longitude = (float) $coordinates[1];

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
