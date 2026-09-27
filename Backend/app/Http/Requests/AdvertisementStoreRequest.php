<?php

namespace App\Http\Requests;

use App\Enum\AmbientType;
use App\Enum\Amenities;
use App\Enum\PropertyType;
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

    /** Um .glb de imóvel raramente passa disso; acima é engano do usuário. */
    public const MODEL_MAX_KB = 30720;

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

        return [
            'ad_type' => ['required', Rule::in([...self::PROPERTY_TYPES, 'service'])],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'images.*' => ['image', 'max:5120'],
            //modelos 3D não têm MIME confiável (.glb costuma chegar como
            //application/octet-stream), então a checagem é pela extensão. Só
            //imóvel tem visualização 3D
            'model_3d' => [Rule::prohibitedIf($isService), 'nullable', 'file', 'extensions:glb,gltf', 'max:'.self::MODEL_MAX_KB],

            //imóvel
            'property_type' => [Rule::requiredIf($isProperty), Rule::enum(PropertyType::class)],
            'ambient_type' => [Rule::requiredIf($isProperty), Rule::enum(AmbientType::class)],
            'rooms' => [Rule::requiredIf($isProperty), 'integer', 'min:0', 'max:50'],
            'bathrooms' => [Rule::requiredIf($isProperty), 'integer', 'min:0', 'max:50'],
            'parking' => [Rule::requiredIf($isProperty), 'integer', 'min:0', 'max:50'],
            'neighborhood' => [Rule::requiredIf($isProperty), 'string', 'max:80'],
            'area' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:200'],
            'postal_code' => ['nullable', 'string', 'max:9'],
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
            'string' => 'O campo :attribute deve ser um texto',
            'integer' => 'O campo :attribute deve ser um número inteiro',
            'numeric' => 'O campo :attribute deve ser um número',
            'min' => 'O campo :attribute deve ser no mínimo :min',
            'max' => 'O campo :attribute excede o limite permitido',
            'in' => 'O valor de :attribute é inválido',
            'exists' => 'Esta :attribute não existe',
            'images.max' => 'São no máximo '.self::MAX_IMAGES.' fotos por anúncio',
            'images.*.image' => 'Cada arquivo enviado precisa ser uma imagem',
            'images.*.max' => 'Cada foto pode ter no máximo 5 MB',
            'model_3d.prohibited' => 'Anúncio de serviço não tem visualização 3D',
            'model_3d.extensions' => 'O modelo 3D precisa ser um arquivo .glb ou .gltf',
            'model_3d.max' => 'O modelo 3D não pode passar de 30 MB',
        ];
    }

    public function attributes(): array
    {
        return [
            'ad_type' => 'tipo do anúncio',
            'title' => 'título',
            'description' => 'descrição',
            'city_id' => 'cidade',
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
            'floor' => 'andar',
            'construction_year' => 'ano de construção',
            'amenities' => 'comodidades',
            'category' => 'categoria',
            'price_unit' => 'unidade de cobrança',
            'price' => 'preço',
        ];
    }
}
