<?php

namespace App\Http\Resources;

use App\Enum\AdvertisementType;
use App\Enum\MediaType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * Forma completa, para o dono do anúncio. Ao contrário da vitrine pública, aqui
 * entram os campos que o formulário de edição precisa devolver preenchidos —
 * endereço, CEP, status — e a lista inteira de fotos, não só a capa.
 *
 * Os nomes dos campos são os mesmos que o formulário envia de volta, para que
 * editar não exija uma tradução entre dois vocabulários.
 */
class AdvertisementOwnerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isProperty = $this->type === AdvertisementType::PROPERTY;
        $property = $this->relationLoaded('property') ? $this->property : null;
        $service = $this->relationLoaded('service') ? $this->service : null;

        return array_merge([
            'id' => $this->id,
            'kind' => $isProperty ? 'property' : 'service',
            'ad_type' => $this->adType($isProperty, $property),
            'status' => $this->status?->value,
            'title' => $this->title,
            'description' => $this->description,
            'city_id' => $this->city_id,
            //o formulário mostra a cidade como texto + UF
            'city_name' => $this->city?->name,
            'city_uf' => $this->city?->acronym,
            'location' => $this->cityLabel(),
            'medias' => $this->medias(),
            'model_3d' => $this->model3d(),
            'is_favorited' => (bool) ($this->is_favorited ?? false),
            'created_at' => $this->created_at?->toIso8601String(),
        ], $isProperty ? $this->propertyFields($property) : $this->serviceFields($service));
    }

    /** O formulário fala 'sale'/'rent'/'service'; o banco guarda em duas colunas. */
    private function adType(bool $isProperty, $property): ?string
    {
        if (! $isProperty) {
            return 'service';
        }

        return match ($property?->business_type?->value) {
            'Rent' => 'rent',
            'Sale' => 'sale',
            default => null,
        };
    }

    private function propertyFields($property): array
    {
        if (! $property) {
            return [];
        }

        return [
            'business_type' => $property->business_type?->value,
            'property_type' => $property->property_type?->value,
            'ambient_type' => $property->ambient_type?->value,
            'price' => (float) $property->price,
            'area' => $property->area === null ? null : (float) $property->area,
            'rooms' => $property->rooms,
            'bathrooms' => $property->bathrooms,
            'parking' => $property->parking,
            'neighborhood' => $property->neighborhood,
            'address' => $property->address,
            'street' => $property->street,
            'number' => $property->number,
            'complement' => $property->complement,
            'postal_code' => $property->postal_code,
            //o ponto no mapa, para o passo "Ponto no mapa" abrir onde está
            'latitude' => $property->latitude === null ? null : (float) $property->latitude,
            'longitude' => $property->longitude === null ? null : (float) $property->longitude,
            'location_precision' => $property->location_precision?->value,
            'location_pinned' => (bool) $property->location_pinned,

            'price_condominium' => $property->price_condominium === null ? null : (float) $property->price_condominium,
            'price_urban_property_tax' => $property->price_urban_property_tax === null ? null : (float) $property->price_urban_property_tax,
            'floor' => $property->floor,
            'construction_year' => $property->construction_year,
            'amenities' => $this->amenities($property),
        ];
    }

    /**
     * O cast devolve uma coleção de enums; o formulário precisa dos valores
     * crus, que é o que ele reenvia ao salvar.
     */
    private function amenities($property): array
    {
        if ($property->amenities === null) {
            return [];
        }

        return collect($property->amenities)
            ->map(fn ($amenity) => is_object($amenity) ? $amenity->value : $amenity)
            ->values()
            ->all();
    }

    private function serviceFields($service): array
    {
        if (! $service) {
            return [];
        }

        return [
            'category' => $service->category,
            //"Fazer orçamento" não tem valor: nulo, e não zero
            'price' => $service->price === null ? null : (float) $service->price,
            'price_unit' => $service->price_type_custom,
        ];
    }

    private function cityLabel(): ?string
    {
        $city = $this->whenLoaded('city');

        if (! $city || $city instanceof MissingValue) {
            return null;
        }

        return $city->name.', '.$city->acronym;
    }

    private function medias(): array
    {
        if (! $this->relationLoaded('medias')) {
            return [];
        }

        //a galeria do formulário lista fotos; o modelo 3D tem campo próprio
        return $this->medias
            ->where('media_type', MediaType::IMAGE)
            ->map(fn ($media) => [
                'id' => $media->id,
                'url' => $media->url,
                'order' => $media->order,
            ])
            ->values()
            ->all();
    }

    private function model3d(): ?array
    {
        if (! $this->relationLoaded('medias')) {
            return null;
        }

        $model = $this->medias->firstWhere('media_type', MediaType::MODEL_3D);

        return $model === null ? null : ['id' => $model->id, 'url' => $model->url];
    }
}
