<?php

namespace App\Services\Proximity;

use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Proximidade pelo Google Maps (Places API New, Text Search).
 *
 * Busca por texto em vez de por tipo: "praia", "posto de gasolina", "Parque
 * Ibirapuera" vão como o usuário escreveu, centrados no imóvel. O Google
 * entende qualquer lugar e nome próprio sem tradução para códigos de tipo — e
 * um tipo inválido derrubaria a requisição inteira com 400.
 *
 * O resultado é só um viés de localização: quem decide se está "perto" é a
 * distância medida aqui (Geo), com o raio pedido.
 *
 * Uma requisição por imóvel (a API não aceita vários centros), em paralelo, e
 * cada resposta em cache por um dia: a Places API é cobrada por requisição.
 */
class GooglePlacesClient
{
    private const URL = 'https://places.googleapis.com/v1/places:searchText';

    public function isEnabled(): bool
    {
        return (bool) config('services.google_places.key');
    }

    /**
     * @param  list<array{0: float, 1: float}>  $points  [latitude, longitude]
     * @return array<int, bool> para cada índice de $points: há um lugar dentro do raio
     */
    public function anyNear(string $query, array $points, int $radius): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Google Maps não configurado.');
        }

        $results = [];
        $pending = [];
        foreach ($points as $index => $point) {
            $cacheKey = 'gplaces:'.sha1($query.'|'.round($point[0], 4).'|'.round($point[1], 4).'|'.$radius);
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

        $timeout = max(1, min(30, (int) config('services.google_places.timeout', 15)));
        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn ($index) => $pool->as((string) $index)
                ->withHeaders([
                    'X-Goog-Api-Key' => config('services.google_places.key'),
                    //só a localização: o que não é pedido não é cobrado
                    'X-Goog-FieldMask' => 'places.location',
                ])
                ->connectTimeout(5)->timeout($timeout)
                ->post(self::URL, [
                    'textQuery' => $query,
                    'languageCode' => 'pt-BR',
                    'regionCode' => 'BR',
                    'pageSize' => 10,
                    'locationBias' => ['circle' => [
                        'center' => ['latitude' => $points[$index][0], 'longitude' => $points[$index][1]],
                        'radius' => (float) $radius,
                    ]],
                ]),
            array_keys($pending),
        ));

        foreach ($pending as $index => $cacheKey) {
            $response = $responses[(string) $index] ?? null;

            if ($response instanceof Throwable || $response === null || ! $response->successful()) {
                $detail = $response instanceof Throwable
                    ? $response->getMessage()
                    : ($response?->status().' '.$response?->json('error.status').' '.$response?->json('error.message'));
                Log::warning('Google Places falhou: '.$detail);
                throw new RuntimeException('O Google Maps não respondeu.');
            }

            $near = false;
            foreach ($response->json('places') ?? [] as $place) {
                $lat = $place['location']['latitude'] ?? null;
                $lng = $place['location']['longitude'] ?? null;
                if (is_numeric($lat) && is_numeric($lng) && Geo::distanceToPath($points[$index], [[(float) $lat, (float) $lng]]) <= $radius) {
                    $near = true;
                    break;
                }
            }

            Cache::put($cacheKey, $near, now()->addDay());
            $results[$index] = $near;
        }

        return $results;
    }
}
