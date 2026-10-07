<?php

namespace App\Services;

use App\Enum\AdvertisementStatus;
use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NaturalLanguagePropertySearchService
{
    public function search(string $text): array
    {
        $interpretation = $this->interpret($text);
        $properties = PropertyService::search($interpretation['filters']);

        if (!empty($interpretation['nearby_place'])) {
            $properties = $this->filterByNearbyPlace($properties, $interpretation['nearby_place']);
        }

        return [
            'query' => $text,
            'filters' => $interpretation['filters'],
            'nearby_place' => $interpretation['nearby_place'] ?? null,
            'unsupported_criteria' => $interpretation['unsupported_criteria'],
            ...$properties->toArray(),
        ];
    }

    private function interpret(string $text): array
    {
        AiSafetyService::validatePrompt($text);
        $safeText = AiSafetyService::sanitizePromptText($text);

        if ($safeText === '') {
            throw new RuntimeException('A consulta enviada à IA está vazia depois da validação de segurança.');
        }

        $apiKey = config('services.google_gemini.key');

        if (empty($apiKey)) {
            throw new RuntimeException('A integração com o Gemini não está configurada. Defina GOOGLE_GEMINI_API_KEY no arquivo .env.');
        }

        try {
            $response = Http::timeout(config('services.google_gemini.timeout', 30))
                ->retry(3, 1000)
                ->acceptJson()
                ->post($this->endpoint($apiKey), [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $this->prompt($safeText)]],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0,
                        'responseMimeType' => 'application/json',
                    ],
                ])
                ->throw();
        } catch (RequestException $exception) {
            throw new RuntimeException('Não foi possível interpretar a busca com o Gemini.', 0, $exception);
        }

        $content = $response->json('candidates.0.content.parts.0.text');
        $cleanedContent = AiSafetyService::validateGeneratedText((string) $content);
        $decoded = json_decode($this->cleanJson($cleanedContent), true);

        if (!is_array($decoded)) {
            throw new RuntimeException('O Gemini retornou uma resposta inválida para a busca.');
        }

        return $this->normalize($decoded);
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
                'keyword' => 'escola',
                'type' => 'school',
                'radius' => 1000,
            ],
            'unsupported_criteria' => [],
        ], JSON_UNESCAPED_UNICODE);

        return "Você é um extrator de filtros para busca de imóveis. Analise o texto em português e responda SOMENTE com JSON válido no formato abaixo. Não invente valores. Use null para filtros não mencionados e uma lista vazia para amenities e unsupported_criteria. Converta valores monetários em números sem símbolo de moeda ou separador de milhar. Quando o texto mencionar proximidade de um estabelecimento como 'perto de uma escola', 'próximo ao supermercado' ou 'a 500 metros de um hospital', extraia isso em 'nearby_place' com keyword, type e radius. Exemplo: {'keyword':'escola','type':'school','radius':1000}. Valores permitidos: status ["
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

        if (is_array($nearbyPlace)) {
            $nearbyPlace = [
                'keyword' => (string) ($nearbyPlace['keyword'] ?? ''),
                'type' => (string) ($nearbyPlace['type'] ?? ''),
                'radius' => (int) ($nearbyPlace['radius'] ?? 1000),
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

            $places = app(HerePlacesService::class)->searchNearby(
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