<?php

namespace App\Http\Requests;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\AmbientType;
use App\Enum\Amenities;
use App\Enum\MediaType;
use App\Enum\PropertyType;
use App\Models\Advertisement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Edição de um anúncio existente. As regras espelham as da criação, com duas
 * diferenças:
 *
 * 1. Nada é obrigatório em si — o que vem no corpo é validado, o que falta fica
 *    como está. Mas um campo enviado em branco continua sendo recusado: apagar
 *    o bairro de um imóvel publicado deixaria o anúncio incompleto na vitrine.
 * 2. Um anúncio não troca de natureza. Imóvel pode virar de venda para aluguel,
 *    porque é a mesma linha em properties; imóvel virando serviço exigiria
 *    apagar o detalhe e recriar em outra tabela, e isso é criar outro anúncio.
 */
class AdvertisementUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** O anúncio que está sendo editado, resolvido pela rota. */
    private function advertisement(): ?Advertisement
    {
        $id = $this->route('advertisement');

        return $id instanceof Advertisement ? $id : Advertisement::find($id);
    }

    private function isProperty(): bool
    {
        return $this->advertisement()?->type === AdvertisementType::PROPERTY;
    }

    /**
     * A cobrança que vale depois da edição: a enviada ou, sem ela, a gravada.
     * Com "Fazer orçamento" o preço pode ficar vazio.
     */
    private function isQuote(): bool
    {
        if ($this->isProperty()) {
            return false;
        }

        $unit = $this->has('price_unit')
            ? $this->input('price_unit')
            : $this->advertisement()?->service?->price_type_custom;

        return $unit === AdvertisementStoreRequest::SERVICE_QUOTE;
    }

    /** O serviço está saindo de "Fazer orçamento" para uma cobrança com valor. */
    private function isLeavingQuote(): bool
    {
        return ! $this->isProperty()
            && ! $this->isQuote()
            && $this->advertisement()?->service?->price_type_custom === AdvertisementStoreRequest::SERVICE_QUOTE;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $isProperty = $this->isProperty();
        $isQuote = $this->isQuote();

        $priceRules = ['numeric', 'min:0', 'max:999999999'];

        //impede a troca de natureza: os valores aceitos são só os do tipo atual
        $allowedAdTypes = $isProperty ? AdvertisementStoreRequest::PROPERTY_TYPES : ['service'];

        return [
            'ad_type' => ['sometimes', Rule::in($allowedAdTypes)],
            'status' => ['sometimes', Rule::enum(AdvertisementStatus::class)],
            'title' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'city_id' => ['sometimes', 'required', 'integer', 'exists:cities,id'],
            //o orçamento dispensa o valor; e quem sai dele precisa informar um,
            //mesmo sem ter mandado o campo — o gravado está vazio
            'price' => match (true) {
                $this->isLeavingQuote() => ['required', ...$priceRules],
                $isQuote => ['nullable', ...$priceRules],
                default => ['sometimes', 'required', ...$priceRules],
            },

            //imóvel
            'property_type' => ['sometimes', 'required', Rule::enum(PropertyType::class)],
            'ambient_type' => ['sometimes', 'required', Rule::enum(AmbientType::class)],
            'rooms' => ['sometimes', 'required', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['sometimes', 'required', 'integer', 'min:0', 'max:50'],
            'parking' => ['sometimes', 'required', 'integer', 'min:0', 'max:50'],
            'neighborhood' => ['sometimes', 'required', 'string', 'max:80'],
            'area' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:200'],
            'postal_code' => ['nullable', 'string', 'max:9'],
            'floor' => ['nullable', 'integer', 'min:0'],
            'construction_year' => ['nullable', 'integer', 'min:1800', 'max:'.date('Y')],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => [Rule::enum(Amenities::class)],

            //serviço
            'category' => ['sometimes', 'required', Rule::in(AdvertisementStoreRequest::SERVICE_CATEGORIES)],
            'price_unit' => ['sometimes', 'required', Rule::in(AdvertisementStoreRequest::SERVICE_PRICE_UNITS)],

            //fotos: as novas chegam como arquivo, as removidas como id
            'images' => ['nullable', 'array', 'max:'.AdvertisementStoreRequest::MAX_IMAGES],
            'images.*' => ['image', 'max:5120'],
            'remove_media_ids' => ['nullable', 'array'],
            'remove_media_ids.*' => ['integer'],

            //modelo 3D: enviar substitui o anterior, e o sinalizador remove
            'model_3d' => [Rule::prohibitedIf(! $isProperty), 'nullable', 'file', 'extensions:glb,gltf', 'max:'.AdvertisementStoreRequest::MODEL_MAX_KB],
            'remove_model_3d' => ['nullable', 'boolean'],
        ];
    }

    /**
     * O teto de fotos vale para o anúncio, não para o envio: sem esta conta,
     * mandar oito fotos novas a cada edição passaria de oito no total. Só é
     * checado quando chegam fotos novas, para um anúncio antigo acima do teto
     * continuar editável no resto.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $incoming = count((array) $this->file('images', []));
                $advertisement = $this->advertisement();

                if ($incoming === 0 || $advertisement === null) {
                    return;
                }

                $removed = array_map('intval', (array) $this->input('remove_media_ids', []));

                $kept = $advertisement->medias()
                    ->where('media_type', MediaType::IMAGE)
                    ->whereNotIn('id', $removed)
                    ->count();

                if ($kept + $incoming > AdvertisementStoreRequest::MAX_IMAGES) {
                    $validator->errors()->add(
                        'images',
                        'Um anúncio tem no máximo '.AdvertisementStoreRequest::MAX_IMAGES.' fotos. Remova alguma antes de enviar novas.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute não pode ficar vazio',
            'string' => 'O campo :attribute deve ser um texto',
            'integer' => 'O campo :attribute deve ser um número inteiro',
            'numeric' => 'O campo :attribute deve ser um número',
            'min' => 'O campo :attribute deve ser no mínimo :min',
            'max' => 'O campo :attribute excede o limite permitido',
            'in' => 'O valor de :attribute é inválido',
            'exists' => 'Esta :attribute não existe',
            'ad_type.in' => 'Um anúncio não pode mudar de tipo depois de criado',
            'model_3d.extensions' => 'O modelo 3D precisa ser um arquivo .glb ou .gltf',
            'model_3d.max' => 'O modelo 3D não pode passar de 30 MB',
            'images.*.image' => 'Cada arquivo enviado precisa ser uma imagem',
            'images.*.max' => 'Cada imagem não pode passar de 5 MB',
            'images.max' => 'Um anúncio tem no máximo '.AdvertisementStoreRequest::MAX_IMAGES.' fotos',
            'model_3d.prohibited' => 'Anúncio de serviço não tem visualização 3D',
        ];
    }

    public function attributes(): array
    {
        return [
            'ad_type' => 'tipo do anúncio',
            'status' => 'situação',
            'title' => 'título',
            'description' => 'descrição',
            'city_id' => 'cidade',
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
            'images' => 'imagens',
            'model_3d' => 'modelo 3D',
        ];
    }
}
