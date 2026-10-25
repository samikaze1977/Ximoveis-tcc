<?php

namespace App\Enum;

/**
 * Até onde a geocodificação conseguiu chegar. O Street View só faz sentido com
 * 'endereco'; o mapa aceita qualquer uma, mas pode marcar as menos precisas.
 */
enum LocationPrecision: string
{
    case ENDERECO = 'endereco';  //rua e número
    case RUA = 'rua';            //rua sem número
    case CEP = 'cep';            //centro do CEP
    case CIDADE = 'cidade';      //centro da cidade
}
