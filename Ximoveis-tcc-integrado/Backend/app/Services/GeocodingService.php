<?php

namespace App\Services;

use App\Enum\LocationPrecision;
use App\Models\Property;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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
     * Ordem de exatidão: quanto menor, mais perto do imóvel. Serve para
     * comparar o que o HERE devolveu com o que a busca pedia.
     */
    private const PRECISION_RANK = [
        LocationPrecision::ENDERECO->value => 0,
        LocationPrecision::RUA->value => 1,
        LocationPrecision::CEP->value => 2,
        LocationPrecision::CIDADE->value => 3,
    ];

    /** @return array{0: float, 1: float, 2: LocationPrecision}|null */
    private static function firstMatch(Property $property, HereMapsClient $here): ?array
    {
        $city = $property->advertisement?->city;

        if (! $city) {
            return null;
        }

        return self::locate([
            'street' => $property->street,
            'number' => $property->number,
            'neighborhood' => $property->neighborhood,
            'postal_code' => $property->postal_code,
            'city' => $city->name,
            'state' => LocationService::UF_NAMES[strtoupper((string) $city->acronym)] ?? $city->state,
        ], $here);
    }

    /**
     * Endereço (em partes) -> [latitude, longitude, precisão], ou null quando
     * nada foi encontrado. Tenta da busca mais precisa para a mais ampla.
     *
     * Uma busca só encerra a procura quando o HERE devolve algo tão exato
     * quanto ela pedia. Se a busca pela rua volta só com o centro da cidade
     * (rua desconhecida), o resultado fica guardado como reserva e a procura
     * continua: o CEP, logo em seguida, costuma cair bem mais perto do imóvel.
     *
     * @param  array{street?: ?string, number?: ?string, neighborhood?: ?string, postal_code?: ?string, city: string, state: string}  $address
     * @return array{0: float, 1: float, 2: LocationPrecision}|null
     *
     * @throws RuntimeException quando o HERE não responde
     */
    public static function locate(array $address, ?HereMapsClient $here = null): ?array
    {
        $here ??= app(HereMapsClient::class);

        $cityName = trim((string) $address['city']);
        $state = trim((string) $address['state']);
        $street = trim((string) ($address['street'] ?? ''));
        $number = trim((string) ($address['number'] ?? ''));
        $neighborhood = trim((string) ($address['neighborhood'] ?? ''));
        $postalCode = trim((string) ($address['postal_code'] ?? ''));

        $attempts = [];

        if ($street !== '') {
            //o bairro entra na busca: sem ele (e sem CEP, que é opcional) uma
            //"Rua São João" que existe em vários bairros da mesma cidade
            //cairia em qualquer uma delas
            $attempts[] = [
                [LocationService::composeAddress($street, $number, null), $neighborhood, $postalCode, $cityName, $state, 'Brasil'],
                $number !== '' ? LocationPrecision::ENDERECO : LocationPrecision::RUA,
            ];
            $attempts[] = [[$street, $cityName, $state, 'Brasil'], LocationPrecision::RUA];
        }

        if ($postalCode !== '') {
            $attempts[] = [[$postalCode, $cityName, $state, 'Brasil'], LocationPrecision::CEP];
        }

        $attempts[] = [[$cityName, $state, 'Brasil'], LocationPrecision::CIDADE];

        $best = null;

        foreach ($attempts as [$parts, $wanted]) {
            //a reserva já é tão exata quanto esta busca conseguiria ser: um
            //número vizinho na mesma rua vale mais do que o meio da rua
            if ($best !== null && self::rank($best[2]) <= self::rank($wanted)) {
                continue;
            }

            $query = implode(', ', array_filter($parts, fn ($part) => $part !== null && $part !== ''));
            $item = $here->geocode($query);
            $position = $item['position'] ?? [];
            $point = self::validPoint($position['lat'] ?? null, $position['lng'] ?? null);

            if ($point === null || ! self::isInCity($item, $cityName)) {
                continue;
            }

            $precision = self::precisionFor($item, $wanted, $number);
            $found = [$point[0], $point[1], $precision];

            if (self::rank($precision) <= self::rank($wanted)) {
                return $found;
            }

            if ($best === null || self::rank($precision) < self::rank($best[2])) {
                $best = $found;
            }
        }

        return $best;
    }

    private static function rank(LocationPrecision $precision): int
    {
        return self::PRECISION_RANK[$precision->value];
    }

    /**
     * O HERE devolve o resultado "mais parecido", e ele pode estar em outra
     * cidade: uma rua que não existe aqui mas existe no município vizinho.
     * Quando a resposta traz a cidade e ela não é a do anúncio, o resultado é
     * descartado. Sem cidade na resposta não há o que conferir.
     */
    private static function isInCity(array $item, string $cityName): bool
    {
        $found = $item['address']['city'] ?? null;

        if (! is_string($found) || trim($found) === '') {
            return true;
        }

        return self::normalize($found) === self::normalize($cityName);
    }

    private static function normalize(string $text): string
    {
        return Str::lower(Str::ascii(preg_replace('/\s+/', ' ', trim($text))));
    }

    /**
     * A precisão vem do que o HERE diz ter encontrado, não do que foi pedido.
     * E "houseNumber" só vale como endereço exato se o número devolvido for o
     * do anúncio: quando o número não existe na base, o HERE responde com o
     * vizinho mais próximo, que pode ficar a quarteirões dali.
     */
    private static function precisionFor(array $item, LocationPrecision $fallback, string $number = ''): LocationPrecision
    {
        $precision = match ((string) ($item['resultType'] ?? '')) {
            'houseNumber' => LocationPrecision::ENDERECO,
            'street', 'intersection', 'addressBlock' => LocationPrecision::RUA,
            'postalCodePoint' => LocationPrecision::CEP,
            'locality', 'administrativeArea' => LocationPrecision::CIDADE,
            default => $fallback,
        };

        $foundNumber = $item['address']['houseNumber'] ?? null;

        if ($precision === LocationPrecision::ENDERECO && $number !== '' && is_scalar($foundNumber)
            && preg_replace('/\D/', '', (string) $foundNumber) !== preg_replace('/\D/', '', $number)) {
            return LocationPrecision::RUA;
        }

        return $precision;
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
            //o que o geocodificador grava nunca é um ponto confirmado à mão
            'location_pinned' => false,
        ])->saveQuietly();
    }

    /**
     * Grava o ponto que o anunciante confirmou no mapa do formulário. É a
     * posição mais confiável que existe (quem conhece o imóvel é ele), então
     * entra como precisão 'endereco' e fica marcada como posta à mão.
     *
     * @param  array{0: float, 1: float}  $point  [latitude, longitude] já validado
     */
    public static function pinProperty(Property $property, array $point): void
    {
        $property->fill([
            'latitude' => $point[0],
            'longitude' => $point[1],
            'location_precision' => LocationPrecision::ENDERECO,
            'geocoded_at' => now(),
            'location_pinned' => true,
        ])->saveQuietly();
    }

}
