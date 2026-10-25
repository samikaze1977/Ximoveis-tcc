<?php

namespace App\Http\Controllers;

use App\Services\LocationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
}
