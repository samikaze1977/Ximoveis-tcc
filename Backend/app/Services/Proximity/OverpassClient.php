<?php

namespace App\Services\Proximity;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Estabelecimentos do OpenStreetMap pela Overpass API: gratuita, sem chave e
 * com boa cobertura no Brasil — ao contrário da Search Box do Mapbox.
 *
 * Uma consulta só para todos os imóveis candidatos: um `around` por imóvel,
 * unidos. Quem está perto de quem é decidido depois, em PHP, pela geometria.
 * A resposta vai para o cache por um dia: praias e escolas não mudam de lugar
 * entre uma busca e outra, e o serviço público tem limite de uso.
 */
class OverpassClient
{
    public function isEnabled(): bool
    {
        return (bool) config('services.overpass.enabled');
    }

    /**
     * @param  list<string>  $selectors
     * @param  list<array{0: float, 1: float}>  $points  [latitude, longitude]
     * @param  bool  $shape  contorno completo (praia) ou só o centro (escola): o
     *                       contorno de centenas de escolas deixava a busca ~5x mais lenta
     * @return list<list<array{0: float, 1: float}>> cada item é a geometria de um lugar (ponto ou linha)
     */
    public function placesNear(array $selectors, array $points, int $radius, bool $shape = false, ?string $name = null): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Consulta ao mapa desativada.');
        }

        $timeout = max(5, min(60, (int) config('services.overpass.timeout', 20)));
        $query = '[out:json][timeout:'.$timeout.'];(';
        //4 casas decimais (~11 m) deixam a consulta estável para o cache
        foreach (array_unique(array_map(fn ($p) => round($p[0], 4).','.round($p[1], 4), $points)) as $point) {
            foreach ($selectors as $selector) {
                $query .= "{$selector}(around:{$radius},{$point});";
            }
        }
        //nome num segundo passo, sobre o que o raio já recortou: com o nome no
        //mesmo seletor o Overpass aplicava a expressão a todos os nomes do
        //mundo antes do raio (~25 s contra ~7 s medidos no Parque Ibirapuera)
        $query .= $name !== null ? ")->.near;nwr.near[\"name\"~\"{$name}\",i];" : ');';
        $query .= $shape ? 'out geom;' : 'out center;';

        return Cache::remember('overpass:'.sha1($query), now()->addDay(), fn () => $this->fetch($query, $timeout));
    }

    private function fetch(string $query, int $timeout): array
    {
        try {
            $response = Http::asForm()
                ->withHeaders(['User-Agent' => 'HomeLink-TCC/1.0 (busca de imoveis)'])
                ->connectTimeout(5)
                ->timeout($timeout + 5)
                ->retry([1000], when: fn ($exception) => $exception instanceof \Illuminate\Http\Client\RequestException
                    && in_array($exception->response->status(), [429, 504], true), throw: false)
                ->post(config('services.overpass.url'), ['data' => $query]);
        } catch (ConnectionException $exception) {
            Log::warning('Overpass inacessível: '.$exception->getMessage());
            throw new RuntimeException('O mapa não respondeu.');
        }

        if (! $response->successful() || ! is_array($response->json('elements'))) {
            Log::warning('Overpass respondeu '.$response->status());
            throw new RuntimeException('O mapa não respondeu.');
        }

        $places = [];
        foreach ($response->json('elements') as $element) {
            foreach (self::geometriesOf($element) as $geometry) {
                if ($geometry !== []) {
                    $places[] = $geometry;
                }
            }
        }

        return $places;
    }

    /**
     * Nó é um ponto; via é uma linha; relação (praia longa, campus) é um
     * conjunto de linhas. Com `out center`, via e relação vêm só como centro.
     */
    private static function geometriesOf(array $element): array
    {
        $toPoints = fn (array $nodes) => array_values(array_map(
            fn ($node) => [(float) $node['lat'], (float) $node['lon']],
            array_filter($nodes, fn ($node) => isset($node['lat'], $node['lon']))
        ));

        if (isset($element['center']['lat'], $element['center']['lon'])) {
            return [[[(float) $element['center']['lat'], (float) $element['center']['lon']]]];
        }

        return match ($element['type'] ?? null) {
            'node' => isset($element['lat'], $element['lon']) ? [[[(float) $element['lat'], (float) $element['lon']]]] : [],
            'way' => [$toPoints($element['geometry'] ?? [])],
            'relation' => array_map(fn ($member) => $toPoints($member['geometry'] ?? []), $element['members'] ?? []),
            default => [],
        };
    }
}
