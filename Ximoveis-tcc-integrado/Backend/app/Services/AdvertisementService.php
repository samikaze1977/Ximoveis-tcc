<?php

namespace App\Services;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\MediaType;
use App\Enum\PropertyType;
use App\Http\Requests\AdvertisementStoreRequest;
use App\Http\Requests\AdvertisementUpdateRequest;
use App\Models\Advertisement;
use App\Models\Media;
use App\Models\Property;
use App\Models\Service;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdvertisementService
{
    /** O formulário fala 'sale'/'rent'; o banco fala BusinessType. */
    private const BUSINESS_TYPES = [
        'sale' => BusinessType::SALE,
        'rent' => BusinessType::RENT,
    ];

    /** Tipos de imóvel que ficam num andar. */
    private const TYPES_WITH_FLOOR = [PropertyType::APARTMENT, PropertyType::COMMERCIAL];

    /**
     * Um anúncio nasce espalhado por três tabelas — advertisements, o detalhe
     * (property ou service) e medias. A transação evita que uma falha no meio
     * deixe um anúncio órfão, sem detalhe, aparecendo quebrado na vitrine.
     */
    public static function createFromRequest(AdvertisementStoreRequest $request): Advertisement
    {
        $data = $request->validated();
        //antes da transação: pode consultar o IBGE, e uma cidade desconhecida
        //devolve erro de validação sem nada gravado
        $data['city_id'] ??= LocationService::resolveCity($data['city_name'], $data['city_uf'])->id;
        $modelFile = self::prepareModel($request->file('model_3d'));

        try {
            $advertisement = DB::transaction(function () use ($data, $request, $modelFile) {
                //status e type são decisão do servidor, não do formulário, e por isso
                //estão em $guarded: atribuídos direto, sem passar por create()
                $advertisement = new Advertisement();
                $advertisement->created_by = $request->user()->id;
                $advertisement->city_id = $data['city_id'];
                $advertisement->title = $data['title'];
                $advertisement->description = $data['description'] ?? null;
                $advertisement->status = AdvertisementStatus::ACTIVE;
                $advertisement->type = $data['ad_type'] === 'service'
                    ? AdvertisementType::SERVICE
                    : AdvertisementType::PROPERTY;
                $advertisement->save();

                $data['ad_type'] === 'service'
                    ? self::createService($advertisement, $data)
                    : self::createProperty($advertisement, $data);

                //a ordem de envio é a ordem da galeria: a primeira foto é a capa
                foreach ($request->file('images', []) as $image) {
                    self::attachImage($advertisement, $image);
                }

                if ($modelFile !== null) {
                    self::attachModel($advertisement, $modelFile);
                }

                return $advertisement;
            });
        } finally {
            ModelOptimizer::discard($modelFile, $request->file('model_3d')?->getRealPath());
        }

        //depois da transação: a chamada ao geocodificador leva segundos e não
        //pode segurar o banco; se falhar, o anúncio já está publicado. O ponto
        //que o anunciante confirmou no mapa dispensa a chamada
        if ($advertisement->type === AdvertisementType::PROPERTY) {
            $pin = self::pinFrom($data);

            $pin !== null
                ? GeocodingService::pinProperty($advertisement->property, $pin)
                : GeocodingService::geocodeProperty($advertisement->property);
        }

        return $advertisement;
    }

    private static function createProperty(Advertisement $advertisement, array $data): void
    {
        $property = new Property([
            'advertisement_id' => $advertisement->id,
            'business_type' => self::BUSINESS_TYPES[$data['ad_type']],
            'property_type' => $data['property_type'],
            'ambient_type' => $data['ambient_type'] ?? null,
            'price' => $data['price'],
            'area' => $data['area'] ?? null,
            'rooms' => $data['rooms'] ?? null,
            'bathrooms' => $data['bathrooms'] ?? null,
            'parking' => $data['parking'] ?? null,
            'neighborhood' => $data['neighborhood'],
            'postal_code' => $data['postal_code'] ?? null,
            'floor' => $data['floor'] ?? null,
            'construction_year' => $data['construction_year'] ?? null,
            'price_condominium' => $data['price_condominium'] ?? null,
            'price_urban_property_tax' => $data['price_urban_property_tax'] ?? null,
            'amenities' => $data['amenities'] ?? null,
        ]);

        //o formulário manda as partes; quem ainda manda a linha única também
        //é atendido (Property::booted() monta uma a partir da outra)
        if (isset($data['street'])) {
            $property->fill(array_intersect_key($data, array_flip(['street', 'number', 'complement'])));
        } else {
            $property->address = $data['address'] ?? null;
        }

        self::applyTypeRules($property);
        $property->save();
    }

    /**
     * Campos que não se aplicam ao tipo escolhido não guardam valor, nem um
     * resto de uma escolha anterior no formulário: terreno não tem cômodos nem
     * vagas, andar só existe em apartamento e sala comercial, e o "ambiente"
     * (quarto privativo, espaço compartilhado) só faz sentido no aluguel.
     */
    private static function applyTypeRules(Property $property): void
    {
        if ($property->property_type === PropertyType::LAND) {
            $property->rooms = 0;
            $property->bathrooms = 0;
            $property->parking = 0;
        }

        if (! in_array($property->property_type, self::TYPES_WITH_FLOOR, true)) {
            $property->floor = null;
        }

        if ($property->business_type !== BusinessType::RENT || $property->ambient_type === null) {
            $property->ambient_type = AmbientType::WHOLE;
        }
    }

    private static function createService(Advertisement $advertisement, array $data): void
    {
        Service::create([
            'advertisement_id' => $advertisement->id,
            'category' => $data['category'],
            'price' => self::isQuote($data['price_unit']) ? null : $data['price'],
            'price_type_custom' => $data['price_unit'],
        ]);
    }

    /**
     * "Fazer orçamento" não tem valor fixo. Um preço que chegue junto — o
     * formulário guarda o último digitado — é descartado, senão a vitrine
     * mostraria um valor que o anunciante não cobra.
     */
    private static function isQuote(?string $priceUnit): bool
    {
        return $priceUnit === AdvertisementStoreRequest::SERVICE_QUOTE;
    }

    private static function attachImage(Advertisement $advertisement, UploadedFile $image, ?int $order = null): void
    {
        $path = $image->store('advertisements', 'public');

        Media::create([
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::IMAGE,
            //caminho relativo de propósito: o front e a API são servidos na
            //mesma origem, e um host fixo aqui quebraria fora de produção
            'url' => '/storage/'.$path,
            'order' => $order ?? self::nextOrder($advertisement),
        ]);
    }

    private static function nextOrder(Advertisement $advertisement): int
    {
        return (int) $advertisement->medias()->where('media_type', MediaType::IMAGE)->max('order') + 1;
    }

    /**
     * O modelo 3D é único por anúncio: enviar um novo troca o anterior, apagando
     * o arquivo antigo — dois modelos deixariam a página de detalhe sem saber
     * qual exibir.
     */
    private static function attachModel(Advertisement $advertisement, string $file): void
    {
        self::removeModel($advertisement);

        //nome sorteado e sempre .glb: o envio só aceita .glb (veja GlbFile), e
        //o arquivo pode ser o otimizado, que nasce num nome temporário
        $path = Storage::disk('public')->putFileAs('models', new File($file), Str::random(40).'.glb');

        Media::create([
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::MODEL_3D,
            'url' => '/storage/'.$path,
            'order' => 0,
        ]);
    }

    /**
     * Otimiza o modelo enviado ANTES da transação: a otimização leva segundos
     * e não pode segurar o banco. Devolve o arquivo a guardar (o otimizado ou,
     * no plano B, o original), ou null quando não veio modelo.
     */
    private static function prepareModel(?UploadedFile $upload): ?string
    {
        return $upload === null ? null : ModelOptimizer::optimize($upload->getRealPath());
    }

    private static function removeModel(Advertisement $advertisement): void
    {
        foreach ($advertisement->medias()->where('media_type', MediaType::MODEL_3D)->get() as $media) {
            self::deleteFile($media);
            $media->delete();
        }
    }

    /**
     * Salvar a edição é uma operação só, ainda que toque quatro tabelas: os
     * campos do anúncio, os do detalhe, as fotos removidas e as adicionadas.
     * Aplicar em partes deixaria o anúncio num estado que o usuário não pediu
     * caso uma delas falhasse — sem foto e sem o texto novo, por exemplo.
     */
    public static function updateFromRequest(
        AdvertisementUpdateRequest $request,
        Advertisement $advertisement
    ): Advertisement {
        $data = $request->validated();
        $addressChanged = false;

        if (isset($data['city_name'])) {
            $data['city_id'] = LocationService::resolveCity($data['city_name'], $data['city_uf'])->id;
        }

        $modelFile = self::prepareModel($request->file('model_3d'));

        try {
            DB::transaction(function () use ($data, $request, $advertisement, &$addressChanged, $modelFile) {
                $advertisement->fill(array_intersect_key($data, array_flip(['title', 'description', 'city_id'])));

                //status continua sendo $guarded: decisão do servidor, atribuída à mão
                if (isset($data['status'])) {
                    $advertisement->status = AdvertisementStatus::from($data['status']);
                }

                $advertisement->save();

                if ($advertisement->type === AdvertisementType::PROPERTY) {
                    $addressChanged = self::updateProperty($advertisement, $data)
                        || $advertisement->wasChanged('city_id');
                } else {
                    self::updateService($advertisement, $data);
                }

                self::removeMedias($advertisement, $data['remove_media_ids'] ?? []);
                self::reorderImages($advertisement, $data['media_order'] ?? []);

                foreach ($request->file('images', []) as $image) {
                    self::attachImage($advertisement, $image);
                }

                if ($request->boolean('remove_model_3d')) {
                    self::removeModel($advertisement);
                }

                if ($modelFile !== null) {
                    self::attachModel($advertisement, $modelFile);
                }
            });
        } finally {
            ModelOptimizer::discard($modelFile, $request->file('model_3d')?->getRealPath());
        }

        //só o endereço move o imóvel no mapa: mudar preço, descrição ou fotos
        //não chama o geocodificador. O ponto confirmado no mapa vale mais do
        //que a geocodificação, inclusive quando o endereço mudou junto
        if ($advertisement->type === AdvertisementType::PROPERTY && $advertisement->property) {
            $pin = self::pinFrom($data);

            if ($pin !== null) {
                GeocodingService::pinProperty($advertisement->property, $pin);
            } elseif ($addressChanged) {
                GeocodingService::geocodeProperty($advertisement->property);
            }
        }

        return $advertisement;
    }

    /**
     * O ponto do mapa enviado pelo formulário, como [latitude, longitude], ou
     * null quando não veio (ou veio fora do Brasil: a validação já recusa, e
     * aqui é a segunda barreira).
     *
     * @return array{0: float, 1: float}|null
     */
    private static function pinFrom(array $data): ?array
    {
        if (! isset($data['latitude'], $data['longitude'])) {
            return null;
        }

        return GeocodingService::validPoint($data['latitude'], $data['longitude']);
    }

    /** @return bool se o endereço (rua, número ou CEP) mudou */
    private static function updateProperty(Advertisement $advertisement, array $data): bool
    {
        $property = $advertisement->property;

        if (! $property) {
            return false;
        }

        $fields = [
            'property_type', 'ambient_type', 'price', 'area', 'rooms', 'bathrooms',
            'parking', 'neighborhood', 'street', 'number', 'complement', 'address',
            'postal_code', 'floor', 'construction_year', 'amenities',
            'price_condominium', 'price_urban_property_tax',
        ];

        $property->fill(array_intersect_key($data, array_flip($fields)));

        //venda vira aluguel na mesma linha; a troca para serviço é barrada na validação
        if (isset($data['ad_type'])) {
            $property->business_type = self::BUSINESS_TYPES[$data['ad_type']];
        }

        self::applyTypeRules($property);

        //o complemento fica de fora: não muda o ponto no mapa. O bairro conta,
        //porque entra na busca do geocodificador (ruas de mesmo nome na mesma
        //cidade). address conta para quem ainda manda a linha única
        $addressChanged = $property->isDirty(['street', 'number', 'address', 'postal_code', 'neighborhood']);


        $property->save();

        return $addressChanged;
    }

    private static function updateService(Advertisement $advertisement, array $data): void
    {
        $service = $advertisement->service;

        if (! $service) {
            return;
        }

        $service->fill(array_intersect_key($data, array_flip(['category', 'price'])));

        if (isset($data['price_unit'])) {
            $service->price_type_custom = $data['price_unit'];
        }

        if (self::isQuote($service->price_type_custom)) {
            $service->price = null;
        }

        $service->save();
    }

    /**
     * Só remove fotos deste anúncio: um id de foto de outro anúncio no corpo da
     * requisição não pode apagar a foto de terceiros, e o id do modelo 3D não
     * serve aqui (ele sai por `remove_model_3d`).
     */
    private static function removeMedias(Advertisement $advertisement, array $mediaIds): void
    {
        if ($mediaIds === []) {
            return;
        }

        $medias = $advertisement->medias()
            ->where('media_type', MediaType::IMAGE)
            ->whereIn('id', $mediaIds)
            ->get();

        foreach ($medias as $media) {
            self::deleteFile($media);
            $media->delete();
        }
    }

    /**
     * Reordena as fotos que ficaram, na ordem de ids que o formulário mandou (a
     * primeira vira a capa). Ids de outro anúncio ou do modelo 3D são
     * ignorados, e fotos que não vieram na lista mantêm a ordem relativa,
     * depois das listadas.
     */
    private static function reorderImages(Advertisement $advertisement, array $mediaIds): void
    {
        if ($mediaIds === []) {
            return;
        }

        $images = $advertisement->medias()
            ->where('media_type', MediaType::IMAGE)
            ->get()
            ->keyBy('id');

        $listed = collect($mediaIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter(fn ($id) => $images->has($id))
            ->map(fn ($id) => $images->get($id));

        $ordered = $listed->concat($images->except($listed->pluck('id')->all())->values());

        foreach ($ordered->values() as $index => $media) {
            if ($media->order !== $index + 1) {
                $media->update(['order' => $index + 1]);
            }
        }
    }

    /**
     * Apagar o anúncio apaga o que só existe por causa dele: detalhe, fotos e
     * os arquivos no disco. Sem isso, cada exclusão deixaria uma imagem órfã
     * ocupando espaço para sempre.
     */
    public static function deleteAdvertisement(Advertisement $advertisement): void
    {
        DB::transaction(function () use ($advertisement) {
            foreach ($advertisement->medias as $media) {
                self::deleteFile($media);
                $media->delete();
            }

            $advertisement->property?->delete();
            $advertisement->service?->delete();

            $advertisement->delete();
        });
    }

    private static function deleteFile(Media $media): void
    {
        //a url é guardada com o prefixo público; o disco só conhece o caminho
        if (! str_starts_with((string) $media->url, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(substr($media->url, strlen('/storage/')));
    }

    public static function isOwner(Advertisement $advertisement): bool
    {
        return auth()->id() === $advertisement->created_by;
    }
}
