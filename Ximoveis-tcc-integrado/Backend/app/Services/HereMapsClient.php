<?php

namespace App\Services;

use App\Services\Proximity\Geo;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class HereMapsClient
{
    private const GEOCODE_URL = 'https://geocode.search.hereapi.com/v1/geocode';

    private const DISCOVER_URL = 'https://discover.search.hereapi.com/v1/discover';

    public function isEnabled(): bool
    {
        $key = config('services.here.api_key');

        return is_string($key) && trim($key) !== '';
    }

    public function geocode(string $query): ?array
    {
        $key = $this->apiKey();

        try {
            $response = Http::connectTimeout(5)
                ->timeout($this->timeout())
                ->get(self::GEOCODE_URL, [
                    'q' => mb_substr($query, 0, 500),
                    'in' => 'countryCode:BRA',
                    'apiKey' => $key,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('HERE Geocoding inacessível por erro de conexão.');
            throw new RuntimeException('O serviço de geolocalização não respondeu.');
        }

        if (! $response->successful() || ! is_array($response->json('items'))) {
            Log::warning('HERE Geocoding respondeu HTTP '.$response->status());
            throw new RuntimeException('O serviço de geolocalização não respondeu.');
        }

        return $response->json('items.0');
    }

    public function searchNearby(
        float $latitude,
        float $longitude,
        string $keyword,
        int $radius = 1000,
        ?string $type = null,
        int $maxResults = 5,
    ): array {
        $items = $this->discover($keyword, [$latitude, $longitude], $radius, $maxResults);
        $results = array_map(fn ($item) => [
            'properties' => [
                'name' => $item['title'] ?? null,
                'category' => $item['categories'][0]['name'] ?? null,
            ],
            'geometry' => ['coordinates' => [
                $item['position']['lng'] ?? null,
                $item['position']['lat'] ?? null,
            ]],
        ], $items);

        return [
            'status' => 'OK',
            'keyword' => $keyword,
            'type' => $type ?? 'keyword',
            'radius' => $radius,
            'location' => ['lat' => $latitude, 'lng' => $longitude],
            'results' => $results,
        ];
    }

    /**
     * @param  list<array{0: float, 1: float}>  $points  [latitude, longitude]
     * @return array<int, bool>
     */
    public function anyNearby(string $query, array $points, int $radius): array
    {
        $key = $this->apiKey();
        $results = [];
        $pending = [];

        foreach ($points as $index => $point) {
            $cacheKey = 'here:nearby:'.sha1($query.'|'.round($point[0], 4).'|'.round($point[1], 4).'|'.$radius);
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                $results[$index] = $cached;
            } else {
                $pending[$index] = $cacheKey;
            }
        }

        if ($pending === []) {
            return $results;
        }

        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn ($index) => $pool->as((string) $index)
                ->connectTimeout(5)
                ->timeout($this->timeout())
                ->get(self::DISCOVER_URL, $this->discoverParameters($query, $points[$index], $radius, $key)),
            array_keys($pending),
        ));

        foreach ($pending as $index => $cacheKey) {
            $response = $responses[(string) $index] ?? null;
            if ($response instanceof Throwable || $response === null || ! $response->successful()) {
                $detail = $response instanceof Throwable
                    ? class_basename($response)
                    : 'HTTP '.($response?->status() ?? 'desconhecido');
                Log::warning('HERE Search falhou: '.$detail);
                throw new RuntimeException('A busca de estabelecimentos no mapa não respondeu.');
            }

            $near = false;
            foreach ($response->json('items') ?? [] as $item) {
                $position = $item['position'] ?? [];
                if (is_numeric($position['lat'] ?? null) && is_numeric($position['lng'] ?? null)
                    && Geo::distanceToPath(
                        $points[$index],
                        [[(float) $position['lat'], (float) $position['lng']]]
                    ) <= $radius) {
                    $near = true;
                    break;
                }
            }

            Cache::put($cacheKey, $near, now()->addDay());
            $results[$index] = $near;
        }

        return $results;
    }

    private function discover(string $query, array $point, int $radius, int $limit): array
    {
        $key = $this->apiKey();

        try {
            $response = Http::connectTimeout(5)
                ->timeout($this->timeout())
                ->get(self::DISCOVER_URL, $this->discoverParameters($query, $point, $radius, $key, $limit));
        } catch (ConnectionException $exception) {
            Log::warning('HERE Search inacessível por erro de conexão.');
            throw new RuntimeException('A busca de estabelecimentos no mapa não respondeu.');
        }

        if (! $response->successful() || ! is_array($response->json('items'))) {
            Log::warning('HERE Search respondeu HTTP '.$response->status());
            throw new RuntimeException('A busca de estabelecimentos no mapa não respondeu.');
        }

        return $response->json('items');
    }

    private function discoverParameters(string $query, array $point, int $radius, string $key, int $limit = 10): array
    {
        return [
            'q' => mb_substr($query, 0, 100),
            'in' => sprintf('circle:%s,%s;r=%d', $point[0], $point[1], $radius),
            'limit' => min(20, max(1, $limit)),
            'lang' => 'pt-BR',
            'apiKey' => $key,
        ];
    }

    private function apiKey(): string
    {
        $key = config('services.here.api_key');
        if (! is_string($key) || trim($key) === '') {
            throw new RuntimeException('Configure HERE_API_KEY para usar a geolocalização.');
        }

        return $key;
    }

    private function timeout(): int
    {
        return max(1, min(30, (int) config('services.here.timeout', 10)));
    }
}
