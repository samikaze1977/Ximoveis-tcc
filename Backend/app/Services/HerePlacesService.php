<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class HerePlacesService
{
    private const NEARBY_URL = 'https://discover.search.hereapi.com/v1/discover';
    private const GEOCODE_URL = 'https://geocode.search.hereapi.com/v1/geocode';

    public function searchNearby(
        float $latitude,
        float $longitude,
        string $keyword,
        int $radius = 1000,
        ?string $type = null,
        int $maxResults = 5,
    ): array {
        $apiKey = config('services.here.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('A integração com a HERE Geocoding & Search API não está configurada. Defina HERE_API_KEY ou COORDINATES_API_TOKEN no arquivo .env.');
        }

        $response = Http::timeout(config('services.here.timeout', 30))
            ->acceptJson()
            ->get(self::NEARBY_URL, [
                'at' => "{$latitude},{$longitude}",
                'in' => "circle:{$latitude},{$longitude};r={$radius}",
                'q' => trim($keyword),
                'limit' => min($maxResults, 100),
                'apiKey' => $apiKey,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Não foi possível consultar os estabelecimentos próximos na HERE Geocoding & Search API.');
        }

        $items = (array) $response->json('items', []);

        return [
            'status' => 'OK',
            'type' => $type ?? 'keyword',
            'keyword' => $keyword,
            'radius' => $radius,
            'location' => [
                'lat' => $latitude,
                'lng' => $longitude,
            ],
            'results' => array_values(array_slice($items, 0, $maxResults)),
        ];
    }

    public function geocodeAddress(string $address): ?array
    {
        $apiKey = config('services.here.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('A integração com a HERE Geocoding & Search API não está configurada. Defina HERE_API_KEY ou COORDINATES_API_TOKEN no arquivo .env.');
        }

        $response = Http::timeout(config('services.here.timeout', 30))
            ->acceptJson()
            ->get(self::GEOCODE_URL, [
                'q' => $address,
                'limit' => 1,
                'apiKey' => $apiKey,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Não foi possível geocodificar o endereço na HERE Geocoding & Search API.');
        }

        $position = $response->json('items.0.position');

        if (!is_array($position) || !is_numeric($position['lat'] ?? null) || !is_numeric($position['lng'] ?? null)) {
            return null;
        }

        return [(float) $position['lat'], (float) $position['lng']];
    }
}
