<?php

namespace App\Http\Requests;

use App\Enum\AmbientType;
use App\Enum\Amenities;
use App\Enum\PropertyType;
use App\Rules\GlbFile;
use App\Services\LocationService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * O formulário oferece três tipos — compra, aluguel e serviço — e cada um pede
 * um conjunto diferente de campos. Aqui `ad_type` decide quais regras valem:
 * exigir quartos de um anúncio de faxina rejeitaria um formulário correto.
 *
 * A versão anterior deste arquivo declarava um namespace que não correspondia
 * ao diretório, então a classe nunca era encontrada e a rota respondia 500.
 */
class AdvertisementStoreRequest extends FormRequest
{
    public const PROPERTY_TYPES = ['sale', 'rent'];

    public const SERVICE_CATEGORIES = [
        'Mudanças', 'Manutenção', 'Limpeza', 'Montagem', 'Reformas', 'Jardinagem',
    ];

    /**
     * Cobrança sem valor fixo: o preço deixa de ser obrigatório e o serviço é
     * gravado sem preço (veja AdvertisementService::createService()).
     */
    public const SERVICE_QUOTE = 'Fazer orçamento';

    public const SERVICE_PRICE_UNITS = ['por hora', 'por diária', 'por serviço', self::SERVICE_QUOTE];

    /** Fotos por anúncio, somando criação e edição; a primeira é a capa. */
    public const MAX_IMAGES = 8;

    /** Limite do modelo 3D, em MB (MODEL_3D_MAX_MB no .env). */
    public static function modelMaxMb(): int
    {
        return (int) config('services.model_3d.max_mb');
    }

    /**
     * Regras do modelo 3D, as mesmas no cadastro e na edição: só .glb, com o
     * conteúdo conferido (GlbFile) e dentro do limite. Só imóvel tem 3D.
     */
    public static function modelRules(bool $prohibited): array
    {
        return [
            Rule::prohibitedIf($prohibited),
            'nullable',
            'file',
            'extensions:glb',
            'max:'.(self::modelMaxMb() * 1024),
            new GlbFile(),
        ];
    }

    public static function modelMessages(): array
    {
        $limit = self::modelMaxMb();

        return [
            'model_3d.prohibited' => 'Anúncio de serviço não tem visualização 3D',
            'model_3d.extensions' => 'Envie o modelo em .glb (no Blender: Arquivo > Exportar > glTF 2.0, formato .glb)',
            'model_3d.max' => "O modelo 3D passou de {$limit} MB",
            //o PHP descarta o arquivo acima do upload_max_filesize antes do
            //Laravel ver: o campo chega como envio que falhou
            'model_3d.uploaded' => "O envio do modelo 3D falhou. Confira se ele tem até {$limit} MB",
        ];
    }

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $isProperty = in_array($this->input('ad_type'), self::PROPERTY_TYPES, true);
        $isService = $this->input('ad_type') === 'service';
        $isQuote = $isService && $this->input('price_unit') === self::SERVICE_QUOTE;
        //terreno não tem cômodos nem vagas; o "ambiente" só existe no aluguel
        $hasRooms = $isProperty && $this->input('property_type') !== PropertyType::LAND->value;
        $isRent = $this->input('ad_type') === 'rent';

        return [
            'ad_type' => ['required', Rule::in([...self::PROPERTY_TYPES, 'service'])],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            //o formulário manda a cidade digitada (nome + UF), que vira um
            //registro de cities no AdvertisementService; city_id continua
            //aceito para quem já tem o id
            'city_name' => ['required_without:city_id', 'nullable', 'string', 'max:80'],
            'city_uf' => ['required_with:city_name', 'nullable', Rule::in(array_keys(LocationService::UF_NAMES))],
            'city_id' => ['required_without:city_name', 'nullable', 'integer', 'exists:cities,id'],
            'images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'images.*' => ['image', 'max:5120'],
            //modelos 3D não têm MIME confiável (.glb costuma chegar como
            //application/octet-stream), então a checagem é pela extensão. Só
            //imóvel tem visualização 3D
            'model_3d' => self::modelRules($isService),

            //imóvel
            'property_type' => [Rule::requiredIf($isProperty), Rule::enum(PropertyType::class)],
            'ambient_type' => [Rule::requiredIf($isProperty && $isRent), 'nullable', Rule::enum(AmbientType::class)],
            'rooms' => [Rule::requiredIf($hasRooms), 'nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => [Rule::requiredIf($hasRooms), 'nullable', 'integer', 'min:0', 'max:50'],
            'parking' => [Rule::requiredIf($hasRooms), 'nullable', 'integer', 'min:0', 'max:50'],
            'neighborhood' => [Rule::requiredIf($isProperty), 'string', 'max:80'],
            'area' => [Rule::requiredIf($isProperty), 'nullable', 'numeric', 'min:1', 'max:999999'],
            'street' => ['nullable', 'string', 'max:150'],
            'number' => ['nullable', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:60'],
            //a linha única de antes, para quem ainda manda o endereço inteiro
            'address' => ['nullable', 'string', 'max:200'],
            'postal_code' => ['nullable', 'string', 'max:9'],
            //o ponto que o anunciante confirmou no mapa (opcional): os dois
            //juntos e dentro do Brasil, os mesmos limites de GeocodingService
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-34,6'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-74,-34'],
            'price_condominium' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'price_urban_property_tax' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'floor' => ['nullable', 'integer', 'min:0'],
            'construction_year' => ['nullable', 'integer', 'min:1800', 'max:'.date('Y')],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => [Rule::enum(Amenities::class)],

            //serviço
            'category' => [Rule::requiredIf($isService), Rule::in(self::SERVICE_CATEGORIES)],
            'price_unit' => [Rule::requiredIf($isService), Rule::in(self::SERVICE_PRICE_UNITS)],

            //comum aos dois, menos o serviço "Fazer orçamento", que não tem valor
            //fixo — um preço enviado junto é descartado ao gravar
            'price' => [Rule::requiredIf(! $isQuote), 'nullable', 'numeric', 'min:0', 'max:999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório',
            'required_without' => 'O campo :attribute é obrigatório',
            'required_with' => 'O campo :attribute é obrigatório',
            'string' => 'O campo :attribute deve ser um texto',
            'integer' => 'O campo :attribute deve ser um número inteiro',
            'numeric' => 'O campo :attribute deve ser um número',
            'min' => 'O campo :attribute deve ser no mínimo :min',
            'max' => 'O campo :attribute excede o limite permitido',
            'in' => 'O valor de :attribute é inválido',
            'between' => 'O ponto no mapa precisa ficar dentro do Brasil',
            'exists' => 'Esta :attribute não existe',
            'images.max' => 'São no máximo '.self::MAX_IMAGES.' fotos por anúncio',
            'images.*.image' => 'Cada arquivo enviado precisa ser uma imagem',
            'images.*.max' => 'Cada foto pode ter no máximo 5 MB',
            ...self::modelMessages(),
        ];
    }

    public function attributes(): array
    {
        return [
            'ad_type' => 'tipo do anúncio',
            'title' => 'título',
            'description' => 'descrição',
            'city_id' => 'cidade',
            'city_name' => 'cidade',
            'city_uf' => 'UF',
            'street' => 'rua',
            'number' => 'número',
            'complement' => 'complemento',
            'price_condominium' => 'condomínio',
            'price_urban_property_tax' => 'IPTU',
            'images' => 'fotos',
            'model_3d' => 'modelo 3D',
            'property_type' => 'tipo de imóvel',
            'ambient_type' => 'tipo de ambiente',
            'rooms' => 'quartos',
            'bathrooms' => 'banheiros',
            'parking' => 'vagas',
            'neighborhood' => 'bairro',
            'area' => 'área',
            'address' => 'endereço',
            'postal_code' => 'CEP',
            'latitude' => 'ponto no mapa',
            'longitude' => 'ponto no mapa',

            'floor' => 'andar',
            'construction_year' => 'ano de construção',
            'amenities' => 'comodidades',
            'category' => 'categoria',
            'price_unit' => 'unidade de cobrança',
            'price' => 'preço',
        ];
    }
}
