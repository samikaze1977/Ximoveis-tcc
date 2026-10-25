<?php

namespace App\Http\Resources;

use App\Enum\AdvertisementType;
use App\Enum\MediaType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;
use Illuminate\Support\Facades\Storage;

/**
 * Página pública de detalhe do anúncio. Mais completa que o card da vitrine —
 * traz todas as fotos, as comodidades e a ficha técnica — e ainda assim mais
 * enxuta que a forma do dono: continua sem CEP e sem o texto do endereço, que
 * só fazem sentido depois do contato.
 *
 * As coordenadas, porém, vão para todos, visitantes inclusive: o Street View e
 * o mapa precisam funcionar sem login. Foi uma decisão do grupo, ciente de que
 * o ponto no mapa indica onde fica o imóvel. A precisão diz se o ponto é do
 * endereço, da rua, do CEP ou só da cidade.
 *
 * O contato do anunciante é o outro ponto sensível. Telefone e e-mail vão só
 * para quem está autenticado; publicá-los numa rota aberta seria entregá-los a
 * qualquer coletor automático que passe pelo site. Sem sessão, sobra o nome.
 */
class AdvertisementDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isProperty = $this->type === AdvertisementType::PROPERTY;
        $property = $this->relationLoaded('property') ? $this->property : null;
        $service = $this->relationLoaded('service') ? $this->service : null;

        return array_merge([
            'id' => $this->id,
            'kind' => $isProperty ? 'property' : 'service',
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->cityLabel(),
            'images' => $this->images(),
            'model_3d' => $this->model3d(),
            //o card "Tour 3D" mostra o tamanho antes de alguém decidir baixar
            'model_3d_size' => $this->model3dSize(),
            'owner' => $this->owner($request),
            //preenchido por scopeWithIsFavoritedBy; sem ele (ou sem conta) é falso
            'is_favorited' => (bool) ($this->is_favorited ?? false),
            'published_at' => $this->created_at?->toIso8601String(),
        ], $isProperty ? $this->propertyFields($property) : $this->serviceFields($service));
    }

    private function propertyFields($property): array
    {
        if (! $property) {
            return ['business_type' => null, 'price' => null];
        }

        return [
            'business_type' => $property->business_type?->value,
            'property_type' => $property->property_type?->value,
            'ambient_type' => $property->ambient_type?->value,
            'price' => (float) $property->price,
            'price_condominium' => $property->price_condominium === null ? null : (float) $property->price_condominium,
            'price_urban_property_tax' => $property->price_urban_property_tax === null ? null : (float) $property->price_urban_property_tax,
            'bedrooms' => $property->rooms,
            'bathrooms' => $property->bathrooms,
            'parking' => $property->parking,
            'area' => $property->area === null ? null : (float) $property->area,
            'neighborhood' => $property->neighborhood,
            'floor' => $property->floor,
            'construction_year' => $property->construction_year,
            'amenities' => $this->amenities($property),
            'latitude' => $property->latitude === null ? null : (float) $property->latitude,
            'longitude' => $property->longitude === null ? null : (float) $property->longitude,
            'location_precision' => $property->location_precision?->value,
        ];
    }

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

        if (! $city || $city instanceof MissingValue) {
            return null;
        }

        return $city->name.', '.$city->acronym;
    }

    /** Todas as fotos, na ordem definida pelo dono; a primeira é a capa. */
    private function images(): array
    {
        if (! $this->relationLoaded('medias')) {
            return [];
        }

        //o modelo 3D compartilha a tabela e não pode entrar na galeria
        return $this->medias
            ->where('media_type', MediaType::IMAGE)
            ->pluck('url')
            ->values()
            ->all();
    }

    private function model3d(): ?string
    {
        if (! $this->relationLoaded('medias')) {
            return null;
        }

        return $this->medias->firstWhere('media_type', MediaType::MODEL_3D)?->url;
    }

    /** Tamanho do .glb em bytes, lido do disco; null sem modelo ou sem arquivo. */
    private function model3dSize(): ?int
    {
        $url = $this->model3d();

        if ($url === null || ! str_starts_with($url, '/storage/')) {
            return null;
        }

        $path = substr($url, strlen('/storage/'));

        return Storage::disk('public')->exists($path) ? Storage::disk('public')->size($path) : null;
    }

    private function owner(Request $request): array
    {
        $creator = $this->relationLoaded('creator') ? $this->creator : null;

        if (! $creator) {
            return ['name' => null, 'contact_visible' => false];
        }

        //a rota é pública: sem o middleware de auth, o guard padrão não enxerga
        //o token, e é preciso pedir o do sanctum explicitamente
        $visible = $request->user('sanctum') !== null;

        return array_filter([
            'name' => $creator->name,
            'contact_visible' => $visible,
            'phone' => $visible ? $creator->phone_number : null,
            'email' => $visible ? $creator->email : null,
        ], fn ($value) => $value !== null);
    }
}
