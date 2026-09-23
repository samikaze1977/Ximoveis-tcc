<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MapboxPlacesService
{
    public function searchNearby(
        float $latitude,
        float $longitude,
        string $keyword,
        int $radius = 1000,
        ?string $type = null,
        int $maxResults = 5,
    ): array {
        $accessToken = config('services.mapbox.access_token') ?: config('services.google_places.key');

        if (empty($accessToken)) {
            throw new RuntimeException('A integração com o Mapbox Search API não está configurada. Defina COORDINATES_API_TOKEN no arquivo .env.');
        }

        $query = trim($keyword);
        $payload = [
            'longitude' => $longitude,
            'latitude' => $latitude,
            'radius' => $radius,
            'limit' => min($maxResults, 10),
            'query' => $query,
            'access_token' => $accessToken,
        ];

        if (!empty($type)) {
            $payload['category'] = $type;
        }

        $response = Http::timeout(config('services.mapbox.timeout', 30))
            ->acceptJson()
            ->get('https://api.mapbox.com/search/searchbox/v1/nearby', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Não foi possível consultar os estabelecimentos próximos no Mapbox Search API.');
        }

        $features = (array) $response->json('features', []);
        $results = array_values(array_slice($features, 0, $maxResults));

        return [
            'status' => 'OK',
            'type' => $type ?? 'keyword',
            'keyword' => $keyword,
            'radius' => $radius,
            'location' => [
                'lat' => $latitude,
                'lng' => $longitude,
            ],
            'results' => $results,
        ];
    }
}
