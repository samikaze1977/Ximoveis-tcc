<?php

namespace App\Services;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\BusinessType;
use App\Enum\MediaType;
use App\Http\Requests\AdvertisementStoreRequest;
use App\Http\Requests\AdvertisementUpdateRequest;
use App\Models\Advertisement;
use App\Models\Media;
use App\Models\Property;
use App\Models\Service;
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

    /**
     * Um anúncio nasce espalhado por três tabelas — advertisements, o detalhe
     * (property ou service) e medias. A transação evita que uma falha no meio
     * deixe um anúncio órfão, sem detalhe, aparecendo quebrado na vitrine.
     */
    public static function createFromRequest(AdvertisementStoreRequest $request): Advertisement
    {
        $data = $request->validated();

        return DB::transaction(function () use ($data, $request) {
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

            if ($request->hasFile('model_3d')) {
                self::attachModel($advertisement, $request->file('model_3d'));
            }

            return $advertisement;
        });
    }

    private static function createProperty(Advertisement $advertisement, array $data): void
    {
        Property::create([
            'advertisement_id' => $advertisement->id,
            'business_type' => self::BUSINESS_TYPES[$data['ad_type']],
            'property_type' => $data['property_type'],
            'ambient_type' => $data['ambient_type'],
            'price' => $data['price'],
            'area' => $data['area'] ?? null,
            'rooms' => $data['rooms'],
            'bathrooms' => $data['bathrooms'],
            'parking' => $data['parking'],
            'neighborhood' => $data['neighborhood'],
            'address' => $data['address'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'floor' => $data['floor'] ?? null,
            'construction_year' => $data['construction_year'] ?? null,
            'amenities' => $data['amenities'] ?? null,
        ]);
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
    private static function attachModel(Advertisement $advertisement, UploadedFile $model): void
    {
        self::removeModel($advertisement);

        //store() nomeia o arquivo pela extensão adivinhada do MIME, e um .glb
        //chega como application/octet-stream: o arquivo viraria .bin e o visor
        //3D não saberia o que fazer com ele. A extensão enviada já passou pela
        //validação, então é ela que vale.
        $extension = strtolower($model->getClientOriginalExtension());
        $path = $model->storeAs('models', Str::random(40).'.'.$extension, 'public');

        Media::create([
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::MODEL_3D,
            'url' => '/storage/'.$path,
            'order' => 0,
        ]);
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

        return DB::transaction(function () use ($data, $request, $advertisement) {
            $advertisement->fill(array_intersect_key($data, array_flip(['title', 'description', 'city_id'])));

            //status continua sendo $guarded: decisão do servidor, atribuída à mão
            if (isset($data['status'])) {
                $advertisement->status = AdvertisementStatus::from($data['status']);
            }

            $advertisement->save();

            $advertisement->type === AdvertisementType::PROPERTY
                ? self::updateProperty($advertisement, $data)
                : self::updateService($advertisement, $data);

            self::removeMedias($advertisement, $data['remove_media_ids'] ?? []);

            foreach ($request->file('images', []) as $image) {
                self::attachImage($advertisement, $image);
            }

            if ($request->boolean('remove_model_3d')) {
                self::removeModel($advertisement);
            }

            if ($request->hasFile('model_3d')) {
                self::attachModel($advertisement, $request->file('model_3d'));
            }

            return $advertisement;
        });
    }

    private static function updateProperty(Advertisement $advertisement, array $data): void
    {
        $property = $advertisement->property;

        if (! $property) {
            return;
        }

        $fields = [
            'property_type', 'ambient_type', 'price', 'area', 'rooms', 'bathrooms',
            'parking', 'neighborhood', 'address', 'postal_code', 'floor',
            'construction_year', 'amenities',
        ];

        $property->fill(array_intersect_key($data, array_flip($fields)));

        //venda vira aluguel na mesma linha; a troca para serviço é barrada na validação
        if (isset($data['ad_type'])) {
            $property->business_type = self::BUSINESS_TYPES[$data['ad_type']];
        }

        $property->save();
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
     * Só remove o que pertence a este anúncio: um id de foto de outro anúncio
     * no corpo da requisição não pode apagar a foto de terceiros.
     */
    private static function removeMedias(Advertisement $advertisement, array $mediaIds): void
    {
        if ($mediaIds === []) {
            return;
        }

        $medias = $advertisement->medias()->whereIn('id', $mediaIds)->get();

        foreach ($medias as $media) {
            self::deleteFile($media);
            $media->delete();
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
