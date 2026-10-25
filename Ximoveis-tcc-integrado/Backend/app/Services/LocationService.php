<?php

namespace App\Services;

use App\Models\City;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Tudo o que o formulário de anúncio precisa para a localização: as UFs, os
 * municípios oficiais (IBGE), o endereço de um CEP (ViaCEP) e a conversão do
 * endereço entre as partes (rua, número, complemento) e a linha única.
 */
class LocationService
{
    public const UF_NAMES = [
        'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas',
        'BA' => 'Bahia', 'CE' => 'Ceará', 'DF' => 'Distrito Federal',
        'ES' => 'Espírito Santo', 'GO' => 'Goiás', 'MA' => 'Maranhão',
        'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul', 'MG' => 'Minas Gerais',
        'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná', 'PE' => 'Pernambuco',
        'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte',
        'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia', 'RR' => 'Roraima',
        'SC' => 'Santa Catarina', 'SP' => 'São Paulo', 'SE' => 'Sergipe',
        'TO' => 'Tocantins',
    ];

    /**
     * Nomes oficiais dos municípios da UF, pelo IBGE. A lista muda raramente e
     * fica em cache por 30 dias. Se o IBGE não responder, devolve uma lista
     * vazia (e não guarda o vazio no cache).
     *
     * @return list<string>
     */
    public static function municipalities(string $uf): array
    {
        $uf = strtoupper($uf);

        if (! isset(self::UF_NAMES[$uf])) {
            return [];
        }

        if ($cached = Cache::get("ibge:municipios:{$uf}")) {
            return $cached;
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(config('services.ibge.timeout'))
                ->get(config('services.ibge.url')."/estados/{$uf}/municipios");
        } catch (ConnectionException $exception) {
            Log::warning('IBGE inacessível: '.$exception->getMessage());

            return [];
        }

        if ($response->failed()) {
            Log::warning('IBGE respondeu HTTP '.$response->status());

            return [];
        }

        $names = collect($response->json())->pluck('nome')->filter()->sort()->values()->all();

        if ($names !== []) {
            Cache::put("ibge:municipios:{$uf}", $names, now()->addDays(30));
        }

        return $names;
    }

    /**
     * A cidade digitada vira um registro da tabela cities: a que já existe, se
     * houver (sem diferenciar maiúsculas e acentos), ou uma nova com o nome
     * oficial do IBGE. Assim "sao paulo" e "São Paulo" são a mesma cidade.
     *
     * Um nome que o IBGE não conhece é recusado. Se o IBGE estiver fora do ar,
     * o nome digitado é aceito, para não impedir a publicação.
     */
    public static function resolveCity(string $name, string $uf): City
    {
        $uf = strtoupper(trim($uf));
        $key = self::normalize($name);

        $existing = City::where('acronym', $uf)->get()
            ->first(fn (City $city) => self::normalize($city->name) === $key);

        if ($existing) {
            return $existing;
        }

        $official = self::municipalities($uf);

        if ($official !== []) {
            $name = collect($official)->first(fn ($candidate) => self::normalize($candidate) === $key)
                ?? throw ValidationException::withMessages([
                    'city_name' => "Não encontramos \"{$name}\" em {$uf}. Escolha uma das cidades sugeridas.",
                ]);
        }

        return City::create(['name' => trim($name), 'state' => self::UF_NAMES[$uf], 'acronym' => $uf]);
    }

    /**
     * Endereço de um CEP pelo ViaCEP, para preencher o formulário: null quando
     * o CEP não existe; exceção quando o ViaCEP não responde.
     *
     * @return array{street: string, neighborhood: string, city: string, uf: string}|null
     *
     * @throws ConnectionException
     */
    public static function addressFromCep(string $cep): ?array
    {
        $response = Http::connectTimeout(3)
            ->timeout(config('services.viacep.timeout'))
            ->get(config('services.viacep.url')."/{$cep}/json/");

        if ($response->failed() || $response->json('erro')) {
            return null;
        }

        return [
            'street' => (string) $response->json('logradouro'),
            'neighborhood' => (string) $response->json('bairro'),
            'city' => (string) $response->json('localidade'),
            'uf' => (string) $response->json('uf'),
        ];
    }

    /**
     * "Rua X, 13 - apto 2" -> ['Rua X', '13', 'apto 2']. Só conta como número o
     * que vem no fim ou antes de um complemento ("-" ou ","); um número seguido
     * de palavra, como em "Rua 7 de Setembro", faz parte do nome da rua.
     *
     * Usado para os endereços gravados antes de existirem os campos separados.
     *
     * @return array{0: string, 1: ?string, 2: ?string} [rua, número, complemento]
     */
    public static function splitAddress(string $address): array
    {
        $pattern = '/^(.*?)'        //a rua (o menor trecho possível)
            .'(?:,\s*|\s+)'         //separador: vírgula ou espaço
            .'(?:n[º°.]?\s*)?'      //"nº", "n°" ou "n." opcional
            .'(\d+[a-z]?)'          //o número, com letra opcional (12A)
            .'\s*(?:[-,]\s*(.*))?$' //fim do texto ou complemento
            .'/iu';

        if (! preg_match($pattern, trim($address), $parts)) {
            return [trim($address), null, null];
        }

        return [trim($parts[1]), $parts[2], ($parts[3] ?? '') === '' ? null : trim($parts[3])];
    }

    /** O caminho inverso: ['Rua X', '13', 'apto 2'] -> "Rua X, 13 - apto 2". */
    public static function composeAddress(?string $street, ?string $number, ?string $complement): ?string
    {
        if (blank($street)) {
            return null;
        }

        return trim($street)
            .(blank($number) ? '' : ', '.trim($number))
            .(blank($complement) ? '' : ' - '.trim($complement));
    }

    private static function normalize(string $name): string
    {
        return Str::lower(Str::ascii(preg_replace('/\s+/', ' ', trim($name))));
    }
}
