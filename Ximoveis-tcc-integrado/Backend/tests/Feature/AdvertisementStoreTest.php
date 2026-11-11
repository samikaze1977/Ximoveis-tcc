<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\BusinessType;
use App\Enum\LocationPrecision;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Criação de anúncio pelo formulário "Anunciar". Um anúncio nasce espalhado por
 * três tabelas, e cada tipo do formulário pede um conjunto diferente de campos —
 * é isso que estes testes protegem.
 */
class AdvertisementStoreTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->city = City::factory()->create();
    }

    private function actingAsUser(): User
    {
        $user = User::factory()->create();

        //a rota exige a habilidade, não só a sessão: autenticar com um token
        //emitido como o AuthController::login() faz
        $this->withHeader(
            'Authorization',
            'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken
        );

        return $user;
    }

    private function propertyPayload(string $adType, array $overrides = []): array
    {
        return array_merge([
            'ad_type' => $adType,
            'title' => 'Apartamento no centro',
            'description' => 'Dois quartos, reformado.',
            'city_id' => $this->city->id,
            'price' => 2500,
            'property_type' => 'Apartment',
            'ambient_type' => 'Whole',
            'rooms' => 2,
            'bathrooms' => 1,
            'parking' => 0,
            'area' => 65,
            'neighborhood' => 'Centro',
        ], $overrides);
    }

    private function servicePayload(array $overrides = []): array
    {
        return array_merge([
            'ad_type' => 'service',
            'title' => 'Faxina residencial',
            'city_id' => $this->city->id,
            'price' => 90,
            'category' => 'Limpeza',
            'price_unit' => 'por hora',
        ], $overrides);
    }

    public function test_it_requires_authentication(): void
    {
        $this->postJson('/api/advertisements', $this->servicePayload())
            ->assertStatus(401);

        $this->assertDatabaseCount('advertisements', 0);
    }

    public function test_it_creates_a_property_for_sale(): void
    {
        $user = $this->actingAsUser();

        $response = $this->postJson('/api/advertisements', $this->propertyPayload('sale', [
            'price' => 850000,
            'amenities' => ['Pool', 'Gym'],
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('advertisement.kind', 'property')
            ->assertJsonPath('advertisement.business_type', BusinessType::SALE->value);

        $advertisement = Advertisement::firstOrFail();

        //status e type são decisão do servidor, não do formulário
        $this->assertSame(AdvertisementStatus::ACTIVE, $advertisement->status);
        $this->assertSame(AdvertisementType::PROPERTY, $advertisement->type);
        $this->assertSame($user->id, $advertisement->created_by);

        $this->assertDatabaseHas('properties', [
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::SALE->value,
            'neighborhood' => 'Centro',
            'rooms' => 2,
        ]);
    }

    public function test_it_creates_a_property_for_rent(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->propertyPayload('rent'))
            ->assertStatus(201)
            ->assertJsonPath('advertisement.business_type', BusinessType::RENT->value);

        $this->assertDatabaseHas('properties', ['business_type' => BusinessType::RENT->value]);
    }

    public function test_it_creates_a_service(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->servicePayload())
            ->assertStatus(201)
            ->assertJsonPath('advertisement.kind', 'service')
            ->assertJsonPath('advertisement.category', 'Limpeza')
            ->assertJsonPath('advertisement.price_unit', 'por hora');

        $this->assertSame(AdvertisementType::SERVICE, Advertisement::firstOrFail()->type);
        $this->assertDatabaseCount('properties', 0);
    }

    public function test_a_service_does_not_require_property_fields(): void
    {
        $this->actingAsUser();

        //exigir quartos de uma faxina rejeitaria um formulário correto
        $this->postJson('/api/advertisements', $this->servicePayload())
            ->assertStatus(201);
    }

    public function test_a_property_requires_its_own_fields(): void
    {
        $this->actingAsUser();

        $payload = $this->propertyPayload('sale');
        unset($payload['rooms'], $payload['neighborhood'], $payload['property_type']);

        $this->postJson('/api/advertisements', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['rooms', 'neighborhood', 'property_type']);
    }

    public function test_a_service_requires_category_and_price_unit(): void
    {
        $this->actingAsUser();

        $payload = $this->servicePayload();
        unset($payload['category'], $payload['price_unit']);

        $this->postJson('/api/advertisements', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category', 'price_unit']);
    }

    public function test_it_rejects_an_unknown_ad_type(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->servicePayload(['ad_type' => 'permuta']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('ad_type');
    }

    public function test_it_rejects_a_city_that_does_not_exist(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->servicePayload(['city_id' => 99999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('city_id');
    }

    public function test_it_stores_every_uploaded_image_in_order(): void
    {
        Storage::fake('public');
        $this->actingAsUser();

        //fake()->image() depende da extensão GD, ausente neste ambiente; para a
        //regra `image` o que importa é o mime declarado
        $this->post('/api/advertisements', $this->propertyPayload('sale', [
            'images' => [
                UploadedFile::fake()->create('capa.jpg', 100, 'image/jpeg'),
                UploadedFile::fake()->create('sala.jpg', 100, 'image/jpeg'),
                UploadedFile::fake()->create('quarto.jpg', 100, 'image/jpeg'),
            ],
        ]), ['Accept' => 'application/json'])->assertStatus(201);

        $medias = Advertisement::firstOrFail()->medias()->get();

        //a ordem de envio é a da galeria: a primeira foto é a capa
        $this->assertCount(3, $medias);
        $this->assertEquals([1, 2, 3], $medias->pluck('order')->all());

        foreach ($medias as $media) {
            //o caminho é relativo de propósito: front e API compartilham a origem
            $this->assertStringStartsWith('/storage/advertisements/', $media->url);
            Storage::disk('public')->assertExists(str_replace('/storage/', '', $media->url));
        }
    }

    public function test_it_rejects_a_file_that_is_not_an_image(): void
    {
        Storage::fake('public');
        $this->actingAsUser();

        $this->post('/api/advertisements', $this->propertyPayload('sale', [
            'images' => [UploadedFile::fake()->create('contrato.pdf', 100, 'application/pdf')],
        ]), ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('images.0');
    }

    public function test_a_failure_leaves_no_orphan_advertisement(): void
    {
        $this->actingAsUser();

        //preço acima do teto: a validação barra antes de qualquer escrita
        $this->postJson('/api/advertisements', $this->propertyPayload('sale', [
            'price' => 10_000_000_000,
        ]))->assertStatus(422);

        $this->assertDatabaseCount('advertisements', 0);
        $this->assertDatabaseCount('properties', 0);
    }

    public function test_the_new_advertisement_appears_in_the_public_listing(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->propertyPayload('rent'))->assertStatus(201);

        $this->getJson('/api/advertisements?type=Property&business_type=Rent')
            ->assertStatus(200)
            ->assertJsonPath('data.0.title', 'Apartamento no centro');
    }

    // --- geocodificação ------------------------------------------------------

    private function enableGeocoding(): void
    {
        config()->set('services.here.api_key', 'test-here-key');
    }

    public function test_a_new_property_is_geocoded_once(): void
    {
        $this->enableGeocoding();
        Http::fake(['https://geocode.search.hereapi.com/*' => Http::response(['items' => [[
            'resultType' => 'houseNumber',
            'position' => ['lat' => -23.5613, 'lng' => -46.6560],
        ]]])]);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->propertyPayload('sale', [
            'address' => 'Avenida Paulista, 1578',
        ]))->assertStatus(201);

        $property = Advertisement::sole()->property;
        $this->assertSame(-23.5613, (float) $property->latitude);
        $this->assertSame(-46.656, (float) $property->longitude);
        $this->assertSame(LocationPrecision::ENDERECO, $property->location_precision);
        Http::assertSentCount(1);
    }

    public function test_a_new_service_is_not_geocoded(): void
    {
        $this->enableGeocoding();
        Http::fake();
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->servicePayload())->assertStatus(201);

        Http::assertNothingSent();
    }

    public function test_an_unreachable_geocoder_does_not_block_publishing(): void
    {
        $this->enableGeocoding();
        Http::fake(['https://geocode.search.hereapi.com/*' => Http::failedConnection()]);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->propertyPayload('sale', [
            'address' => 'Avenida Paulista, 1578',
        ]))->assertStatus(201);

        $this->assertNull(Advertisement::sole()->property->latitude);
    }
}
