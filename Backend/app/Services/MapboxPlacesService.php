<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

class MapboxPlacesService
{
    public function searchNearby(float $latitude, float $longitude, string $keyword, int $radius = 1000, ?string $type = null, int $maxResults = 5): array
    {
        $token = config('services.mapbox.access_token');
        if (!config('services.mapbox.nearby_enabled') || !$token) {
            throw new RuntimeException('A consulta de estabelecimentos próximos está indisponível nesta região.');
        }
        try {
            $response = Http::connectTimeout(5)->timeout(10)->acceptJson()->get('https://api.mapbox.com/search/searchbox/v1/forward', [
                'q' => mb_substr($keyword, 0, 100), 'access_token' => $token,
                'proximity' => $longitude.','.$latitude, 'types' => 'poi', 'limit' => 10,
            ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Não foi possível consultar os estabelecimentos próximos.');
        }
        if (!$response->successful() || !is_array($response->json('features'))) {
            throw new RuntimeException('Não foi possível consultar os estabelecimentos próximos.');
        }
        // A proximidade da API é uma preferência; validamos o raio em metros.
        $results = collect($response->json('features'))->filter(function ($feature) use ($latitude, $longitude, $radius) {
            $point = $feature['geometry']['coordinates'] ?? null;
            if (!is_array($point) || count($point) < 2 || !is_numeric($point[0]) || !is_numeric($point[1])) return false;
            $a = sin(deg2rad($point[1] - $latitude) / 2) ** 2 + cos(deg2rad($latitude)) * cos(deg2rad($point[1])) * sin(deg2rad($point[0] - $longitude) / 2) ** 2;
            return 6371000 * 2 * asin(min(1, sqrt($a))) <= $radius;
        })->take(min(10, max(1, $maxResults)))->values()->all();
        return ['status' => 'OK', 'keyword' => $keyword, 'type' => $type ?? 'keyword', 'radius' => $radius, 'location' => ['lat' => $latitude, 'lng' => $longitude], 'results' => $results];
    }
}
