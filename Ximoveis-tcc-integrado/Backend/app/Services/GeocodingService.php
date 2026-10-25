<?php

namespace App\Services;

use App\Enum\LocationPrecision;
use App\Models\Property;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use RuntimeException;

/**
 * Endereço -> latitude/longitude pelo Nominatim (OpenStreetMap).
 *
 * Roda uma vez, quando o imóvel é criado ou o endereço muda, e o resultado fica
 * gravado no imóvel. O Nominatim é gratuito e permite guardar o resultado; a
 * Geocoding API do Google só permite guardar coordenadas por 30 dias.
 *
 * Política de uso (https://operations.osmfoundation.org/policies/nominatim/):
 * no máximo 1 requisição por segundo e um User-Agent que identifique o app,
 * com um e-mail de contato (NOMINATIM_EMAIL no .env).
 *
 * Falhar aqui nunca impede a publicação: o imóvel fica sem coordenadas e o
 * motivo vai para o log.
 */
class GeocodingService
{
    public static function geocodeProperty(Property $property): void
    {
        if (! config('services.nominatim.email')) {
            Log::warning('Geocodificação desligada: defina NOMINATIM_EMAIL no .env (a política do Nominatim exige um contato).');

            return;
        }

        try {
            $found = self::firstMatch($property);
        } catch (ConnectionException|LockTimeoutException|RuntimeException $exception) {
            //Nominatim fora do ar, lento ou ocupado: tentar as buscas mais amplas
            //falharia do mesmo jeito. O imóvel fica sem coordenadas, e o
            //comando imoveis:geocodificar tenta de novo depois
            Log::warning("Geocodificação do imóvel #{$property->id} falhou: ".$exception->getMessage());
            self::save($property, null);

            return;
        }

        if ($found === null) {
            Log::warning("Geocodificação do imóvel #{$property->id}: nenhum resultado para o endereço.");
        } elseif (in_array($found[2], [LocationPrecision::CEP, LocationPrecision::CIDADE], true)) {
            Log::warning("Geocodificação do imóvel #{$property->id}: endereço não localizado com exatidão (precisão: {$found[2]->value}).");
        } else {
            Log::info("Geocodificação do imóvel #{$property->id}: precisão {$found[2]->value}.");
        }

        //sem resultado também grava: um endereço novo e inválido não pode ficar
        //com as coordenadas do endereço antigo
        self::save($property, $found);
    }

    /**
     * Tenta da busca mais precisa para a mais ampla e para na primeira que
     * encontrar algo.
     *
     * @return array{0: float, 1: float, 2: LocationPrecision}|null
     */
    private static function firstMatch(Property $property): ?array
    {
        $city = $property->advertisement?->city;

        if (! $city) {
            return null;
        }

        //o Nominatim entende o nome do estado, não a sigla; a coluna state é
        //texto livre, por isso o nome vem da sigla
        $place = [
            'city' => $city->name,
            'state' => LocationService::UF_NAMES[strtoupper((string) $city->acronym)] ?? $city->state,
        ];
        $street = trim((string) $property->street);
        $number = trim((string) $property->number);
        $postalCode = trim((string) $property->postal_code);

        $attempts = [];

        if ($street !== '') {
            //1. rua e número (o complemento não ajuda a achar o ponto); sem
            //número, o ponto é só da rua
            $attempts[] = [
                array_filter([...$place, 'street' => LocationService::composeAddress($street, $number, null), 'postalcode' => $postalCode]),
                $number !== '' ? LocationPrecision::ENDERECO : LocationPrecision::RUA,
            ];
            //2. só a rua, e sem CEP: um CEP que não existe no OSM derruba a busca
            $attempts[] = [[...$place, 'street' => $street], LocationPrecision::RUA];
        }

        if ($postalCode !== '') {
            $attempts[] = [['postalcode' => $postalCode], LocationPrecision::CEP];
        }

        $attempts[] = [$place, LocationPrecision::CIDADE];

        foreach ($attempts as [$params, $precision]) {
            $point = self::search($params);

            if ($point !== null) {
                return [$point[0], $point[1], $precision];
            }
        }

        return null;
    }

    /**
     * Uma busca estruturada no Nominatim.
     *
     * O lock faz as requisições saírem uma de cada vez, venham do site ou do
     * comando; dentro dele, espera-se o que faltar para 1 segundo desde a
     * anterior.
     *
     * @return array{0: float, 1: float}|null [latitude, longitude]
     */
    private static function search(array $params): ?array
    {
        $email = config('services.nominatim.email');

        $response = Cache::lock('nominatim', 10)->block(config('services.nominatim.lock_wait'), function () use ($params, $email) {
            $wait = (float) Cache::get('nominatim:last_request', 0) + 1 - microtime(true);

            if ($wait > 0) {
                Sleep::usleep((int) ($wait * 1_000_000));
            }

            try {
                return Http::withHeaders(['User-Agent' => "HomeLink-TCC/1.0 ({$email})"])
                    ->connectTimeout(3)
                    ->timeout(config('services.nominatim.timeout'))
                    ->get(config('services.nominatim.url'), [
                        ...$params,
                        'country' => 'Brasil',
                        'countrycodes' => 'br',
                        'format' => 'jsonv2',
                        'limit' => 1,
                        'email' => $email,
                    ]);
            } finally {
                Cache::put('nominatim:last_request', microtime(true), 60);
            }
        });

        if ($response->failed()) {
            throw new RuntimeException('Nominatim respondeu HTTP '.$response->status());
        }

        $first = $response->json('0');

        if (! is_array($first) || ! is_numeric($first['lat'] ?? null) || ! is_numeric($first['lon'] ?? null)) {
            return null;
        }

        return [(float) $first['lat'], (float) $first['lon']];
    }

    /** @param  array{0: float, 1: float, 2: LocationPrecision}|null  $found */
    private static function save(Property $property, ?array $found): void
    {
        $property->fill([
            'latitude' => $found[0] ?? null,
            'longitude' => $found[1] ?? null,
            'location_precision' => $found[2] ?? null,
            'geocoded_at' => $found === null ? null : now(),
        ])->saveQuietly();
    }
}
