<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\BusinessType;
use App\Models\Advertisement;
use App\Models\Media;
use App\Models\Property;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Vitrine pública consumida pelas páginas Comprar, Alugar e Serviços.
 */
class AdvertisementListingTest extends TestCase
{
    use RefreshDatabase;

    private function property(BusinessType $businessType, array $advertisement = []): Property
    {
        $ad = Advertisement::factory()->create($advertisement);

        return Property::factory()->create([
            'advertisement_id' => $ad->id,
            'business_type' => $businessType,
        ]);
    }

    public function test_the_listing_is_public(): void
    {
        $this->getJson('/api/advertisements')->assertStatus(200);
    }

    public function test_it_filters_properties_for_sale(): void
    {
        $this->property(BusinessType::SALE);
        $this->property(BusinessType::RENT);

        $response = $this->getJson('/api/advertisements?type=Property&business_type=Sale')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->assertSame('Sale', $response->json('data.0.business_type'));
        $this->assertSame('property', $response->json('data.0.kind'));
    }

    public function test_it_filters_properties_for_rent(): void
    {
        $this->property(BusinessType::SALE);
        $this->property(BusinessType::RENT);

        $this->getJson('/api/advertisements?type=Property&business_type=Rent')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.business_type', 'Rent');
    }

    public function test_it_filters_services(): void
    {
        $this->property(BusinessType::SALE);
        Service::factory()->create(['category' => 'Limpeza']);

        $this->getJson('/api/advertisements?type=Service')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kind', 'service')
            ->assertJsonPath('data.0.category', 'Limpeza');
    }

    /** Rascunho, pausado e encerrado não podem aparecer na vitrine. */
    public function test_it_only_lists_active_advertisements(): void
    {
        $this->property(BusinessType::SALE, ['status' => AdvertisementStatus::ACTIVE]);
        $this->property(BusinessType::SALE, ['status' => AdvertisementStatus::SKETCH]);
        $this->property(BusinessType::SALE, ['status' => AdvertisementStatus::PAUSED]);
        $this->property(BusinessType::SALE, ['status' => AdvertisementStatus::CLOSED]);

        $this->getJson('/api/advertisements')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_it_exposes_the_card_fields_of_a_property(): void
    {
        $property = $this->property(BusinessType::SALE);
        Media::factory()->create([
            'advertisement_id' => $property->advertisement_id,
            'url' => 'https://images.example.com/foto.jpg',
        ]);

        $this->getJson('/api/advertisements')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'kind', 'title', 'location', 'image', 'business_type', 'price', 'bedrooms', 'bathrooms', 'area']],
            ])
            ->assertJsonPath('data.0.image', 'https://images.example.com/foto.jpg');
    }

    /** A listagem é pública: colunas sensíveis do imóvel não podem vazar. */
    public function test_it_does_not_expose_raw_property_columns(): void
    {
        $this->property(BusinessType::SALE);

        $item = $this->getJson('/api/advertisements')->json('data.0');

        foreach (['postal_code', 'address', 'price_urban_property_tax', 'latitude', 'longitude', 'created_by'] as $field) {
            $this->assertArrayNotHasKey($field, $item, "$field não deveria aparecer na vitrine pública");
        }
    }

    public function test_it_rejects_an_unknown_business_type(): void
    {
        $this->getJson('/api/advertisements?business_type=Qualquer')
            ->assertStatus(422)
            ->assertJsonValidationErrors('business_type');
    }

    /**
     * Cada card mostra cidade e imagem, que vivem em outras tabelas. Sem eager
     * loading a listagem faria consultas proporcionais ao número de anúncios.
     */
    public function test_the_listing_does_not_query_once_per_advertisement(): void
    {
        $countQueries = function (int $ads) {
            for ($i = 0; $i < $ads; $i++) {
                $property = $this->property(BusinessType::SALE);
                Media::factory()->create(['advertisement_id' => $property->advertisement_id]);
            }

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/advertisements')->assertStatus(200);
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $queries;
        };

        $countQueries(1);

        $withFew = $countQueries(1);
        $withMany = $countQueries(8);

        $this->assertSame(
            $withFew,
            $withMany,
            "A vitrine passou de {$withFew} para {$withMany} consultas ao crescer o número de anúncios (N+1)."
        );
    }
}
