<?php

namespace Database\Seeders;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Media;
use App\Models\Property;
use App\Models\Service;
use App\Models\User;
use Database\Factories\MediaFactory;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Seeder;

/**
 * Popula a vitrine com anúncios de teste. É idempotente: se já houver anúncio
 * no banco, não faz nada — rodar de novo não duplica a listagem.
 */
class AdvertisementSeeder extends Seeder
{
    private const PROPERTY_TYPE_LABELS = [
        'House' => 'Casa',
        'Apartment' => 'Apartamento',
        'Land' => 'Terreno',
        'Commercial' => 'Sala comercial',
        'Rural' => 'Chácara',
        'Other' => 'Imóvel',
    ];

    private const NEIGHBOURHOODS = [
        'Vila Madalena', 'Pinheiros', 'Moema', 'Itaim Bibi', 'Morumbi',
        'Lapa', 'Consolação', 'Tatuapé', 'Jardins', 'Perdizes',
        'Butantã', 'Santana',
    ];

    /**
     * Só tipos residenciais na vitrine de teste: o card sempre mostra quartos e
     * banheiros, e "Terreno com 3 quartos" desmentiria o próprio anúncio.
     */
    private const SEEDED_PROPERTY_TYPES = [PropertyType::HOUSE, PropertyType::APARTMENT];

    /** Faixa de preço coerente com a unidade cobrada. */
    private const SERVICE_PRICING = [
        'por hora' => [60, 220],
        'por diária' => [180, 600],
        'por serviço' => [300, 2800],
    ];

    private const SERVICE_TITLES = [
        'Mudanças' => 'Mudança residencial com equipe própria',
        'Manutenção' => 'Manutenção hidráulica e elétrica',
        'Limpeza' => 'Limpeza pós-obra e faxina pesada',
        'Montagem' => 'Montagem e desmontagem de móveis',
        'Reformas' => 'Reforma completa de apartamentos',
        'Jardinagem' => 'Jardinagem e paisagismo residencial',
    ];

    public function run(): void
    {
        if (Advertisement::exists()) {
            $this->command?->info('Já existem anúncios; seeder ignorado.');

            return;
        }

        $author = User::first() ?? User::factory()->create();
        $cities = City::count() > 0 ? City::all() : City::factory()->count(6)->create();

        $photos = MediaFactory::PHOTO_IDS;
        shuffle($photos);
        $photoIndex = 0;
        $nextPhoto = function () use (&$photoIndex, $photos) {
            return $photos[$photoIndex++ % count($photos)];
        };

        foreach ([BusinessType::SALE, BusinessType::RENT] as $businessType) {
            for ($i = 0; $i < 8; $i++) {
                $neighbourhood = self::NEIGHBOURHOODS[array_rand(self::NEIGHBOURHOODS)];
                $propertyType = fake()->randomElement(self::SEEDED_PROPERTY_TYPES);
                $rooms = fake()->numberBetween(1, 5);

                $advertisement = Advertisement::factory()->create([
                    'created_by' => $author->id,
                    'city_id' => $cities->random()->id,
                    'title' => $this->propertyTitle($propertyType, $rooms, $neighbourhood),
                    'description' => fake()->paragraph(3),
                    'status' => AdvertisementStatus::ACTIVE,
                    'type' => AdvertisementType::PROPERTY,
                ]);

                Property::factory()->create([
                    'advertisement_id' => $advertisement->id,
                    'business_type' => $businessType,
                    'property_type' => $propertyType,
                    'neighborhood' => $neighbourhood,
                    'rooms' => $rooms,
                    'price' => $businessType === BusinessType::SALE
                        ? fake()->randomFloat(2, 250_000, 2_400_000)
                        : fake()->randomFloat(2, 1_500, 8_500),
                ]);

                Media::factory()->create([
                    'advertisement_id' => $advertisement->id,
                    'url' => MediaFactory::photoUrl($nextPhoto()),
                    'order' => 1,
                ]);
            }
        }

        foreach (ServiceFactory::CATEGORIES as $category) {
            $advertisement = Advertisement::factory()->service()->create([
                'created_by' => $author->id,
                'city_id' => $cities->random()->id,
                'title' => self::SERVICE_TITLES[$category],
                'description' => fake()->paragraph(2),
                'status' => AdvertisementStatus::ACTIVE,
            ]);

            $unit = array_rand(self::SERVICE_PRICING);
            [$min, $max] = self::SERVICE_PRICING[$unit];

            Service::factory()->create([
                'advertisement_id' => $advertisement->id,
                'category' => $category,
                'price' => fake()->randomFloat(2, $min, $max),
                'price_type_custom' => $unit,
            ]);

            Media::factory()->create([
                'advertisement_id' => $advertisement->id,
                'url' => MediaFactory::photoUrl($nextPhoto()),
                'order' => 1,
            ]);
        }

        $this->command?->info('Criados '.Advertisement::count().' anúncios de teste.');
    }

    private function propertyTitle(PropertyType $type, int $rooms, string $neighbourhood): string
    {
        $label = self::PROPERTY_TYPE_LABELS[$type->value] ?? 'Imóvel';

        return in_array($type, [PropertyType::LAND, PropertyType::COMMERCIAL], true)
            ? "{$label} — {$neighbourhood}"
            : "{$label} {$rooms} quartos — {$neighbourhood}";
    }
}
