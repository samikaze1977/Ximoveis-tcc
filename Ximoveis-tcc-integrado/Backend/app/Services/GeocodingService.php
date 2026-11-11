<?php

namespace App\Services;

use App\Enum\LocationPrecision;
use App\Models\Property;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Endereço -> latitude/longitude pela HERE Geocoding & Search API.
 *
 * Roda uma vez, quando o imóvel é criado ou o endereço muda, e o resultado fica
 * gravado no imóvel. A chave da API fica em HERE_API_KEY.
 *
 * Falhar aqui nunca impede a publicação: o imóvel fica sem coordenadas e o
 * motivo vai para o log.
 */
class GeocodingService
{
    /** [mínimo, máximo] do Brasil continental, como na migração de geolocalização. */
    private const BRAZIL_LATITUDE = [-34.0, 6.0];

    private const BRAZIL_LONGITUDE = [-74.0, -34.0];

    public static function geocodeProperty(Property $property): void
    {
        if (! app(HereMapsClient::class)->isEnabled()) {
            Log::warning('Geocodificação desligada: defina HERE_API_KEY no .env.');

            return;
        }

        try {
            $found = self::firstMatch($property, app(HereMapsClient::class));
        } catch (RuntimeException $exception) {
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
    private static function firstMatch(Property $property, HereMapsClient $here): ?array
    {
        $city = $property->advertisement?->city;

        if (! $city) {
            return null;
        }

        $place = [
            'city' => $city->name,
            'state' => LocationService::UF_NAMES[strtoupper((string) $city->acronym)] ?? $city->state,
        ];
        $street = trim((string) $property->street);
        $number = trim((string) $property->number);
        $postalCode = trim((string) $property->postal_code);

        $attempts = [];

        if ($street !== '') {
            $attempts[] = [
                [LocationService::composeAddress($street, $number, null), $postalCode, $city->name, $place['state'], 'Brasil'],
                $number !== '' ? LocationPrecision::ENDERECO : LocationPrecision::RUA,
            ];
            $attempts[] = [[$street, $city->name, $place['state'], 'Brasil'], LocationPrecision::RUA];
        }

        if ($postalCode !== '') {
            $attempts[] = [[$postalCode, $city->name, $place['state'], 'Brasil'], LocationPrecision::CEP];
        }

        $attempts[] = [[$city->name, $place['state'], 'Brasil'], LocationPrecision::CIDADE];

        foreach ($attempts as [$parts, $fallbackPrecision]) {
            $query = implode(', ', array_filter($parts, fn ($part) => $part !== null && $part !== ''));
            $item = $here->geocode($query);
            $position = $item['position'] ?? [];
            $point = self::validPoint($position['lat'] ?? null, $position['lng'] ?? null);

            if ($point !== null) {
                $precision = self::precisionFor((string) ($item['resultType'] ?? ''), $fallbackPrecision);

                return [$point[0], $point[1], $precision];
            }
        }

        return null;
    }

    private static function precisionFor(string $resultType, LocationPrecision $fallback): LocationPrecision
    {
        return match ($resultType) {
            'houseNumber' => LocationPrecision::ENDERECO,
            'street' => LocationPrecision::RUA,
            'postalCodePoint' => LocationPrecision::CEP,
            'locality', 'administrativeArea' => LocationPrecision::CIDADE,
            default => $fallback,
        };
    }

    /**
     * Converte o par de coordenadas (por exemplo, "-23.5613") em [latitude,
     * longitude] ou null. Recusa o que não é número finito, a ordem trocada
     * (latitude -46 não existe) e tudo fora do Brasil, o que também deixa de
     * fora (0, 0), o "ponto nulo" no oceano. Os limites são os mesmos da
     * migração add_geolocation_to_properties_table.
     *
     * @return array{0: float, 1: float}|null
     */
    public static function validPoint(mixed $latitude, mixed $longitude): ?array
    {
        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        //"1e999" é numérico para o PHP e vira INF
        if (! is_finite($latitude) || ! is_finite($longitude)) {
            return null;
        }

        if ($latitude < self::BRAZIL_LATITUDE[0] || $latitude > self::BRAZIL_LATITUDE[1]
            || $longitude < self::BRAZIL_LONGITUDE[0] || $longitude > self::BRAZIL_LONGITUDE[1]) {
            return null;
        }

        //a coluna é decimal(10, 7): mais casas só seriam cortadas pelo banco
        return [round($latitude, 7), round($longitude, 7)];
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
