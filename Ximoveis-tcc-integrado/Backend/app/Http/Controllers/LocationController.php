<?php

namespace App\Http\Controllers;

use App\Services\GeocodingService;
use App\Services\HereMapsClient;
use App\Services\LocationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Apoio ao formulário de anúncio: o endereço de um CEP e as cidades de uma UF.
 * O front chama estas rotas em vez de ir direto ao ViaCEP e ao IBGE, para ter
 * um lugar só com tempo limite, cache e tratamento de erro.
 */
class LocationController extends Controller
{
    /** GET /api/location/cep/{cep} */
    public function cep(string $cep)
    {
        $digits = preg_replace('/\D/', '', $cep);

        if (strlen($digits) !== 8) {
            return response()->json(['message' => 'O CEP precisa ter 8 dígitos'], 422);
        }

        try {
            $address = LocationService::addressFromCep($digits);
        } catch (ConnectionException $exception) {
            Log::warning('ViaCEP inacessível: '.$exception->getMessage());

            return response()->json(['message' => 'Não foi possível consultar o CEP agora. Preencha o endereço à mão.'], 503);
        }

        if ($address === null) {
            return response()->json(['message' => 'CEP não encontrado'], 404);
        }

        return response()->json(['data' => $address]);
    }

    /**
     * GET /api/location/cities?uf=SP. Lista vazia quando o IBGE não responde:
     * o campo continua aceitando o que for digitado.
     */
    public function cities(Request $request)
    {
        $request->validate(['uf' => ['required', 'string', 'size:2']]);

        return response()->json(['data' => LocationService::municipalities($request->query('uf'))]);
    }

    /**
     * POST /api/location/geocode — onde o endereço digitado cai no mapa, para
     * o passo "Ponto no mapa" do formulário abrir já perto do imóvel. Nada é
     * gravado: o anunciante confere, ajusta o ponto e só então publica.
     *
     * Usa a mesma busca que posiciona o imóvel na publicação
     * (GeocodingService::locate), então o que aparece aqui é o que seria gravado.
     */
    public function geocode(Request $request, HereMapsClient $here)
    {
        $address = $request->validate([
            'street' => ['nullable', 'string', 'max:150'],
            'number' => ['nullable', 'string', 'max:20'],
            'neighborhood' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:9'],
            'city_name' => ['required', 'string', 'max:80'],
            'city_uf' => ['required', Rule::in(array_keys(LocationService::UF_NAMES))],
        ], [
            'required' => 'Informe a cidade e a UF para localizar o endereço',
            'in' => 'UF inválida',
        ]);

        $unavailable = response()->json([
            'message' => 'Não foi possível localizar o endereço agora. Posicione o ponto à mão no mapa.',
            'error' => 'geocoding_unavailable',
        ], 503);

        if (! $here->isEnabled()) {
            return $unavailable;
        }

        try {
            $found = GeocodingService::locate([
                'street' => $address['street'] ?? null,
                'number' => $address['number'] ?? null,
                'neighborhood' => $address['neighborhood'] ?? null,
                'postal_code' => $address['postal_code'] ?? null,
                'city' => $address['city_name'],
                'state' => LocationService::UF_NAMES[$address['city_uf']],
            ], $here);
        } catch (RuntimeException $exception) {
            return $unavailable;
        }

        if ($found === null) {
            return response()->json(['message' => 'Não encontramos este endereço no mapa. Posicione o ponto à mão.'], 404);
        }

        return response()->json(['data' => [
            'latitude' => $found[0],
            'longitude' => $found[1],
            'precision' => $found[2]->value,
        ]]);
    }

}
