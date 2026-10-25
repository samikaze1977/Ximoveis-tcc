<?php

namespace App\Http\Resources;

use App\Enum\AdvertisementType;
use App\Enum\MediaType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Forma enxuta para as vitrines públicas. A listagem não devolve o modelo cru:
 * o endpoint é aberto, e a tabela carrega campos que não interessam ao card
 * (código postal, IPTU, endereço exato).
 *
 * O preço vai como número; a formatação em reais é decisão de apresentação e
 * fica no cliente.
 */
class AdvertisementListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isProperty = $this->type === AdvertisementType::PROPERTY;
        $property = $this->whenLoaded('property');
        $service = $this->whenLoaded('service');

        return array_merge([
            'id' => $this->id,
            'type' => $this->type->value,
            'kind' => $isProperty ? 'property' : 'service',
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->cityLabel(),
            'image' => $this->coverImage(),
            //preenchido por scopeWithIsFavoritedBy; sem ele (ou sem conta) é falso
            'is_favorited' => (bool) ($this->is_favorited ?? false),
        ], $isProperty ? $this->propertyFields($property) : $this->serviceFields($service));
    }

    private function propertyFields($property): array
    {
        if (! $property || $property instanceof \Illuminate\Http\Resources\MissingValue) {
            return ['business_type' => null, 'price' => null];
        }

        return [
            'business_type' => $property->business_type?->value,
            'property_type' => $property->property_type?->value,
            'price' => (float) $property->price,
            'bedrooms' => $property->rooms,
            'bathrooms' => $property->bathrooms,
            'area' => $property->area === null ? null : (float) $property->area,
            'neighborhood' => $property->neighborhood,
        ];
    }

    private function serviceFields($service): array
    {
        if (! $service || $service instanceof \Illuminate\Http\Resources\MissingValue) {
            return ['category' => null, 'price' => null];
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

        if (! $city || $city instanceof \Illuminate\Http\Resources\MissingValue) {
            return null;
        }

        return $city->name.', '.$city->acronym;
    }

    private function coverImage(): ?string
    {
        $medias = $this->whenLoaded('medias');

        if (! $medias || $medias instanceof \Illuminate\Http\Resources\MissingValue) {
            return null;
        }

        //só foto pode ser capa: o modelo 3D também mora em medias e viraria a
        //imagem do card se entrasse na conta
        return $medias->firstWhere('media_type', MediaType::IMAGE)?->url;
    }
}
