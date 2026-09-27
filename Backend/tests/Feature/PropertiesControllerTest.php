<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Property;
use App\Models\User;
use App\Services\PropertyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use function PHPUnit\Framework\assertEquals;

class PropertiesControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_property_and_its_advertisement(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'Belo Horizonte',
            'state' => 'Minas Gerais',
            'acronym' => 'MG',
        ]);

        Sanctum::actingAs($user, ['auth_token']);

        $payload = [
            'city_id' => $city->id,
            'title' => 'Apartamento em destaque',
            'description' => 'Excelente localização',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::APARTMENT->value,
            'price' => 350000.00,
            'area' => 85.50,
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 1,
            'neighborhood' => 'Centro',
            'postal_code' => '30100-000',
            'address' => 'Rua das Flores, 123',
            'ambient_type' => AmbientType::WHOLE->value,
            'floor' => 8,
            'construction_year' => 2020,
            'guest_capacity' => 4,
            'price_condominium' => 500.00,
            'price_urban_property_tax' => 300.00,
        ];

        $response = $this->postJson('/api/properties', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Propriedade criada com sucesso');

        $this->assertDatabaseHas('advertisements', [
            'title' => 'Apartamento em destaque',
            'city_id' => $city->id,
            'created_by' => $user->id,
        ]);

        $this->assertDatabaseHas('properties', [
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::APARTMENT->value,
            'price' => '350000.00',
            'address' => 'Rua das Flores, 123',
        ]);
    }

    public function test_it_updates_a_property_and_its_advertisement_for_the_owner(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'Curitiba',
            'state' => 'Paraná',
            'acronym' => 'PR',
        ]);

        Sanctum::actingAs($user, ['auth_token']);

        $advertisement = Advertisement::forceCreate([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Título antigo',
            'description' => 'Descrição antiga',
            'status' => AdvertisementStatus::PENDING->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $property = Property::create([
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::RENT->value,
            'property_type' => PropertyType::HOUSE->value,
            'price' => 1800.00,
            'area' => 90.00,
            'rooms' => 2,
            'bathrooms' => 1,
            'parking' => 1,
            'neighborhood' => 'Bairro antigo',
            'address' => 'Rua antiga, 10',
            'ambient_type' => AmbientType::WHOLE->value,
        ]);

        $response = $this->putJson('/api/properties/' . $property->id, [
            'advertisement_id' => $advertisement->id,
            'city_id' => $city->id,
            'title' => 'Título atualizado',
            'description' => 'Descrição atualizada',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::HOUSE->value,
            'price' => 420000.00,
            'area' => 110.00,
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 2,
            'neighborhood' => 'Bairro novo',
            'address' => 'Rua nova, 77',
            'ambient_type' => AmbientType::WHOLE->value,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Propriedade e anúncio atualizados com sucesso');

        $this->assertDatabaseHas('advertisements', [
            'id' => $advertisement->id,
            'title' => 'Título atualizado',
            'status' => AdvertisementStatus::ACTIVE->value,
        ]);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'business_type' => BusinessType::SALE->value,
            'price' => '420000.00',
            'address' => 'Rua nova, 77',
        ]);
    }

    public function test_it_filters_properties_by_price_location_and_rooms(): void
    {
        $city = City::create([
            'name' => 'Belo Horizonte',
            'state' => 'Minas Gerais',
            'acronym' => 'MG',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Imóvel compatível',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $matchingProperty = Property::create([
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::APARTMENT->value,
            'price' => 350000.00,
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 1,
            'neighborhood' => 'Centro',
            'address' => 'Rua das Flores, 123',
            'ambient_type' => AmbientType::WHOLE->value,
        ]);

        $otherAdvertisement = Advertisement::forceCreate([
            'created_by' => $advertisement->created_by,
            'city_id' => $city->id,
            'title' => 'Imóvel incompatível',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Property::create([
            'advertisement_id' => $otherAdvertisement->id,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::HOUSE->value,
            'price' => 500000.00,
            'rooms' => 2,
            'bathrooms' => 2,
            'parking' => 2,
            'neighborhood' => 'Centro',
            'address' => 'Rua das Palmeiras, 456',
            'ambient_type' => AmbientType::WHOLE->value,
        ]);

        $response = $this->getJson('/api/properties?min_price=300000&max_price=400000&location=Belo%20Horizonte&rooms=3');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingProperty->id);
    }

    public function test_it_filters_properties_by_additional_criteria(): void
    {
        $city = City::create([
            'name' => 'Curitiba',
            'state' => 'Paraná',
            'acronym' => 'PR',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Casa compatível',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $property = Property::create([
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::HOUSE->value,
            'price' => 450000.00,
            'area' => 140.00,
            'rooms' => 4,
            'bathrooms' => 3,
            'parking' => 2,
            'neighborhood' => 'Batel',
            'address' => 'Rua das Araucárias, 10',
            'ambient_type' => AmbientType::WHOLE->value,
            'construction_year' => 2020,
        ]);

        $response = $this->getJson('/api/properties?city_id='.$city->id.'&status=Active&property_type=House&min_area=100&min_rooms=3&min_bathrooms=2&min_parking=1&min_construction_year=2015');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $property->id);
    }

    public function test_it_searches_properties_from_natural_language_using_gemini(): void
    {
        config()->set('services.google_gemini.key', 'test-gemini-key');

        $city = City::create([
            'name' => 'Belo Horizonte',
            'state' => 'Minas Gerais',
            'acronym' => 'MG',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Apartamento perto de escola',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $property = Property::create([
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::APARTMENT->value,
            'price' => 450000.00,
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 1,
            'neighborhood' => 'Centro',
            'address' => 'Rua das Flores, 123',
            'ambient_type' => AmbientType::WHOLE->value,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'filters' => [
                                    'max_price' => 500000,
                                    'location' => 'Belo Horizonte',
                                    'rooms' => 3,
                                ],
                                'unsupported_criteria' => ['perto de uma escola'],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        Sanctum::actingAs(User::factory()->create(), ['auth_token']);
        $response = $this->postJson('/api/properties/ai-search', [
            'text' => 'Quero um imóvel perto de uma escola, com 3 quartos e preço máximo de R$ 500.000,00.',
        ]);

        $response->assertOk()
            ->assertJsonPath('filters.max_price', 500000)
            ->assertJsonPath('filters.rooms', 3)
            ->assertJsonPath('unsupported_criteria.0', 'perto de uma escola')
            ->assertJsonPath('data.0.id', $property->id);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'generativelanguage.googleapis.com'));
    }

    public function test_it_searches_properties_nearby_places_using_mapbox_search_and_natural_language(): void
    {
        config()->set('services.google_gemini.key', 'test-gemini-key');
        config()->set('services.mapbox.access_token', 'test-mapbox-token');
        config()->set('services.mapbox.nearby_enabled', true);

        $city = City::create([
            'name' => 'Belo Horizonte',
            'state' => 'Minas Gerais',
            'acronym' => 'MG',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Apartamento perto de escola',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $matchingProperty = Property::create([
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::APARTMENT->value,
            'price' => 420000.00,
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 1,
            'neighborhood' => 'Centro',
            'address' => 'Rua das Flores, 123',
            'ambient_type' => AmbientType::WHOLE->value,
            'coordinates' => [-19.9167, -43.9345],
        ]);

        $otherAdvertisement = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Apartamento sem escola próxima',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Property::create([
            'advertisement_id' => $otherAdvertisement->id,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::APARTMENT->value,
            'price' => 400000.00,
            'rooms' => 2,
            'bathrooms' => 1,
            'parking' => 1,
            'neighborhood' => 'Santa Efigênia',
            'address' => 'Rua da Lua, 10',
            'ambient_type' => AmbientType::WHOLE->value,
            'coordinates' => [-19.8500, -43.9500],
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'filters' => [
                                    'max_price' => 500000,
                                    'location' => 'Belo Horizonte',
                                ],
                                'nearby_place' => [
                                    'keyword' => 'escola',
                                    'type' => 'school',
                                    'radius' => 1000,
                                ],
                                'unsupported_criteria' => [],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
            'https://api.mapbox.com/search/searchbox/v1/forward*' => Http::response([
                'features' => [
                    [
                        'properties' => [
                            'name' => 'Escola Municipal',
                            'category' => 'school',
                        ],
                        'geometry' => [
                            'coordinates' => [-43.9345, -19.9167],
                        ],
                    ],
                ],
            ], 200),
        ]);

        Sanctum::actingAs(User::factory()->create(), ['auth_token']);
        $response = $this->postJson('/api/properties/ai-search', [
            'text' => 'Quero um imóvel em Belo Horizonte com preço máximo de R$ 500.000,00 perto de uma escola.',
        ]);

        $response->assertOk()
            ->assertJsonPath('nearby_place.keyword', 'escola')
            ->assertJsonPath('nearby_place.type', 'school')
            ->assertJsonPath('data.0.id', $matchingProperty->id);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.mapbox.com/search/searchbox/v1/forward'));
    }

    public function test_it_searches_properties_using_real_gemini_api(): void
    {
        if (filter_var(env('RUN_GEMINI_INTEGRATION_TESTS', false), FILTER_VALIDATE_BOOL) !== true) {
            $this->markTestSkipped('Teste de integração real do Gemini desativado.');
        }

        $this->assertNotEmpty(config('services.google_gemini.key'), 'GOOGLE_GEMINI_API_KEY não está configurada.');

        $city = City::create([
            'name' => 'Belo Horizonte',
            'state' => 'Minas Gerais',
            'acronym' => 'MG',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Apartamento para venda',
            'description' => 'Imóvel residencial em Belo Horizonte',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $property = Property::create([
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::APARTMENT->value,
            'price' => 450000.00,
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 1,
            'neighborhood' => 'Centro',
            'address' => 'Rua das Flores, 123',
            'ambient_type' => AmbientType::WHOLE->value,
        ]);

        Sanctum::actingAs(User::factory()->create(), ['auth_token']);
        $response = $this->postJson('/api/properties/ai-search', [
            'text' => 'Busco apartamento à venda em Belo Horizonte, com 3 quartos e preço máximo de R$ 500.000.',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'query',
                'filters',
                'unsupported_criteria',
                'data',
                'current_page',
                'per_page',
                'total',
            ]);

        $this->assertSame(3, $response->json('filters.rooms'));
        $this->assertLessThanOrEqual(500000, (float) $response->json('filters.max_price'));
        $this->assertContains($property->id, array_column($response->json('data'), 'id'));
    }

    public function test_geocoding_api(){
        config()->set('services.mapbox.access_token', 'test-mapbox-token');
        Http::fake(['https://api.mapbox.com/search/geocode/v6/forward*' => Http::response(['features' => [['geometry' => ['coordinates' => [-43.9, -19.9]]]]])]);
        $coordinates = PropertyService::getCoordinates('rua frederico trentini,299');

        $this->assertIsArray($coordinates);
        $this->assertCount(2, $coordinates);
        $this->assertGreaterThanOrEqual(-90, (float) $coordinates[0]);
        $this->assertLessThanOrEqual(90, (float) $coordinates[0]);
        $this->assertGreaterThanOrEqual(-180, (float) $coordinates[1]);
        $this->assertLessThanOrEqual(180, (float) $coordinates[1]);
    }
}
