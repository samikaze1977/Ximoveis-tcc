<?php

namespace Tests\Feature;

use App\Enum\LocationPrecision;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Property;
use App\Models\User;
use App\Services\GeocodingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * O ponto do imóvel no mapa: o que o geocodificador devolve é conferido antes
 * de valer, e o ponto que o anunciante confirma no formulário vale mais do que
 * qualquer geocodificação. É o que mantém o Street View na rua certa.
 */
class LocationPinTest extends TestCase
{
    use RefreshDatabase;

    private const HERE_GEOCODE = 'https://geocode.search.hereapi.com/v1/geocode*';

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.here.api_key', 'test-here-key');
        $this->city = City::factory()->create(['name' => 'São Paulo', 'state' => 'São Paulo', 'acronym' => 'SP']);
    }

    private function actingAsUser(?User $user = null): User
    {
        $user ??= User::factory()->create();

        $this->withHeader(
            'Authorization',
            'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken
        );

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'ad_type' => 'sale',
            'title' => 'Casa na Vila Mariana',
            'city_id' => $this->city->id,
            'price' => 850000,
            'property_type' => 'House',
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 1,
            'area' => 120,
            'neighborhood' => 'Vila Mariana',
            'street' => 'Rua Domingos de Morais',
            'number' => '2187',
            'postal_code' => '04035-000',
        ], $overrides);
    }

    private static function item(string $type, array $address = [], float $lat = -23.5936, float $lng = -46.6368): array
    {
        return ['resultType' => $type, 'position' => ['lat' => $lat, 'lng' => $lng], 'address' => $address];
    }

    private function property(array $attributes = []): Property
    {
        $advertisement = Advertisement::factory()->create(['city_id' => $this->city->id]);

        return Property::factory()->create(array_merge([
            'advertisement_id' => $advertisement->id,
            'street' => 'Rua Domingos de Morais',
            'number' => '2187',
            'neighborhood' => 'Vila Mariana',
            'postal_code' => '04035-000',
        ], $attributes));
    }

    // --- o que o geocodificador devolve é conferido --------------------------

    public function test_the_neighborhood_is_sent_to_tell_same_named_streets_apart(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(['items' => [self::item('houseNumber')]])]);

        GeocodingService::geocodeProperty($this->property());

        Http::assertSent(fn ($request) => str_contains($request['q'], 'Vila Mariana'));
    }

    public function test_a_street_search_that_only_finds_the_city_keeps_looking_and_prefers_the_postal_code(): void
    {
        //rua desconhecida: as duas buscas pela rua voltam só com o centro da
        //cidade; o CEP, em seguida, cai bem mais perto
        Http::fake([self::HERE_GEOCODE => Http::sequence()
            ->push(['items' => [self::item('locality', [], -23.5505, -46.6333)]])
            ->push(['items' => [self::item('locality', [], -23.5505, -46.6333)]])
            ->push(['items' => [self::item('postalCodePoint', [], -23.5930, -46.6370)]])]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $property->refresh();
        $this->assertSame(LocationPrecision::CEP, $property->location_precision);
        $this->assertSame(-23.593, (float) $property->latitude);
        Http::assertSentCount(3);
    }

    public function test_the_city_centre_is_still_used_when_nothing_better_exists(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(['items' => [self::item('locality', [], -23.5505, -46.6333)]])]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $this->assertSame(LocationPrecision::CIDADE, $property->refresh()->location_precision);
    }

    public function test_a_result_in_another_city_is_discarded(): void
    {
        //a rua não existe em São Paulo, e o HERE devolve a de mesmo nome em Osasco
        Http::fake([self::HERE_GEOCODE => Http::sequence()
            ->push(['items' => [self::item('houseNumber', ['city' => 'Osasco'], -23.5329, -46.7917)]])
            ->push(['items' => [self::item('street', ['city' => 'Osasco'], -23.5329, -46.7917)]])
            ->push(['items' => [self::item('postalCodePoint', ['city' => 'São Paulo'], -23.5930, -46.6370)]])]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $property->refresh();
        $this->assertSame(-23.593, (float) $property->latitude);
        $this->assertSame(LocationPrecision::CEP, $property->location_precision);
    }

    public function test_the_city_is_compared_without_accents_or_case(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(['items' => [self::item('houseNumber', ['city' => 'SAO PAULO', 'houseNumber' => '2187'])]])]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $this->assertSame(LocationPrecision::ENDERECO, $property->refresh()->location_precision);
    }

    public function test_a_different_house_number_is_only_street_precision(): void
    {
        //o número não existe na base e o HERE responde com o vizinho mais próximo
        Http::fake([self::HERE_GEOCODE => Http::response(['items' => [self::item('houseNumber', ['city' => 'São Paulo', 'houseNumber' => '1500'])]])]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $this->assertSame(LocationPrecision::RUA, $property->refresh()->location_precision);
        Http::assertSentCount(1);
    }

    public function test_geocoding_never_marks_the_point_as_pinned(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(['items' => [self::item('houseNumber')]])]);
        $property = $this->property(['location_pinned' => true]);

        GeocodingService::geocodeProperty($property);

        $this->assertFalse($property->refresh()->location_pinned);
    }

    // --- o ponto confirmado pelo anunciante ----------------------------------

    public function test_a_confirmed_pin_is_stored_and_skips_the_geocoder(): void
    {
        Http::fake();
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload([
            'latitude' => -23.5936412,
            'longitude' => -46.6368127,
        ]))->assertStatus(201);

        $property = Advertisement::sole()->property;
        $this->assertSame(-23.5936412, (float) $property->latitude);
        $this->assertSame(-46.6368127, (float) $property->longitude);
        $this->assertSame(LocationPrecision::ENDERECO, $property->location_precision);
        $this->assertTrue($property->location_pinned);
        $this->assertNotNull($property->geocoded_at);
        Http::assertNothingSent();
    }

    public function test_a_pin_works_without_a_geocoder_key(): void
    {
        config()->set('services.here.api_key', null);
        Http::fake();
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload([
            'latitude' => -23.5936412,
            'longitude' => -46.6368127,
        ]))->assertStatus(201);

        $this->assertTrue(Advertisement::sole()->property->location_pinned);
    }

    public function test_a_pin_outside_brazil_is_refused(): void
    {
        Http::fake();
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['latitude' => 38.72, 'longitude' => -9.14]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->assertDatabaseCount('advertisements', 0);
    }

    public function test_half_a_pin_is_refused(): void
    {
        Http::fake();
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['latitude' => -23.59]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['longitude']);
    }

    public function test_a_service_ignores_a_pin(): void
    {
        Http::fake();
        $this->actingAsUser();

        $this->postJson('/api/advertisements', [
            'ad_type' => 'service',
            'title' => 'Faxina residencial',
            'city_id' => $this->city->id,
            'price' => 90,
            'category' => 'Limpeza',
            'price_unit' => 'por hora',
            'latitude' => -23.59,
            'longitude' => -46.63,
        ])->assertStatus(201);

        Http::assertNothingSent();
    }

    private function publishedBy(User $user, array $propertyAttributes = []): Advertisement
    {
        $advertisement = Advertisement::factory()->create(['city_id' => $this->city->id, 'created_by' => $user->id]);
        Property::factory()->create(array_merge([
            'advertisement_id' => $advertisement->id,
            'street' => 'Rua Domingos de Morais',
            'number' => '2187',
            'neighborhood' => 'Vila Mariana',
            'postal_code' => '04035-000',
            'latitude' => -23.5,
            'longitude' => -46.6,
            'location_precision' => LocationPrecision::RUA,
        ], $propertyAttributes));

        return $advertisement;
    }

    public function test_editing_can_move_the_pin_without_changing_the_address(): void
    {
        Http::fake();
        $advertisement = $this->publishedBy($this->actingAsUser());

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'latitude' => -23.5936412,
            'longitude' => -46.6368127,
        ])->assertStatus(200);

        $property = $advertisement->property->refresh();
        $this->assertSame(-23.5936412, (float) $property->latitude);
        $this->assertTrue($property->location_pinned);
        $this->assertSame(LocationPrecision::ENDERECO, $property->location_precision);
        Http::assertNothingSent();
    }

    public function test_a_pin_sent_with_a_new_address_wins_over_the_geocoder(): void
    {
        Http::fake();
        $advertisement = $this->publishedBy($this->actingAsUser());

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'street' => 'Avenida Paulista',
            'number' => '1578',
            'latitude' => -23.5613,
            'longitude' => -46.656,
        ])->assertStatus(200);

        $this->assertSame(-23.5613, (float) $advertisement->property->refresh()->latitude);
        Http::assertNothingSent();
    }

    public function test_a_new_address_without_a_pin_is_geocoded_again_and_drops_the_old_pin(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(['items' => [self::item('houseNumber', [], -23.5613, -46.656)]])]);
        $advertisement = $this->publishedBy($this->actingAsUser(), ['location_pinned' => true]);

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'street' => 'Avenida Paulista',
            'number' => '1578',
        ])->assertStatus(200);

        $property = $advertisement->property->refresh();
        $this->assertSame(-23.5613, (float) $property->latitude);
        $this->assertFalse($property->location_pinned);
    }

    public function test_editing_other_fields_keeps_the_pin(): void
    {
        Http::fake();
        $advertisement = $this->publishedBy($this->actingAsUser(), [
            'latitude' => -23.5936412,
            'longitude' => -46.6368127,
            'location_pinned' => true,
        ]);

        $this->putJson("/api/advertisements/{$advertisement->id}", ['title' => 'Novo título', 'price' => 900000])
            ->assertStatus(200);

        $property = $advertisement->property->refresh();
        $this->assertSame(-23.5936412, (float) $property->latitude);
        $this->assertTrue($property->location_pinned);
        Http::assertNothingSent();
    }

    public function test_a_blank_pin_in_the_edit_form_leaves_the_coordinates_alone(): void
    {
        //o formulário de edição manda todos os campos, e o ponto ainda não
        //confirmado vai em branco: isso não pode apagar as coordenadas
        Http::fake();
        $advertisement = $this->publishedBy($this->actingAsUser());

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'title' => 'Novo título',
            'latitude' => null,
            'longitude' => null,
        ])->assertStatus(200);

        $this->assertSame(-23.5, (float) $advertisement->property->refresh()->latitude);
    }

    public function test_the_edit_form_receives_the_current_pin(): void
    {
        $advertisement = $this->publishedBy($this->actingAsUser(), ['location_pinned' => true]);

        $this->getJson("/api/advertisements/{$advertisement->id}/edit")
            ->assertStatus(200)
            ->assertJsonPath('data.latitude', -23.5)
            ->assertJsonPath('data.longitude', -46.6)
            ->assertJsonPath('data.location_precision', 'rua')
            ->assertJsonPath('data.location_pinned', true);
    }

    // --- prévia do endereço no mapa (POST /api/location/geocode) --------------

    private function addressPayload(array $overrides = []): array
    {
        return array_merge([
            'street' => 'Rua Domingos de Morais',
            'number' => '2187',
            'neighborhood' => 'Vila Mariana',
            'postal_code' => '04035-000',
            'city_name' => 'São Paulo',
            'city_uf' => 'SP',
        ], $overrides);
    }

    public function test_the_address_preview_requires_login(): void
    {
        Http::fake();

        $this->postJson('/api/location/geocode', $this->addressPayload())->assertStatus(401);

        Http::assertNothingSent();
    }

    public function test_the_address_preview_returns_the_point_and_its_precision_without_saving(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(['items' => [self::item('houseNumber', ['city' => 'São Paulo', 'houseNumber' => '2187'])]])]);
        $this->actingAsUser();

        $this->postJson('/api/location/geocode', $this->addressPayload())
            ->assertStatus(200)
            ->assertExactJson(['data' => ['latitude' => -23.5936, 'longitude' => -46.6368, 'precision' => 'endereco']]);

        $this->assertDatabaseCount('properties', 0);
        Http::assertSent(fn ($request) => str_contains($request['q'], 'Rua Domingos de Morais, 2187')
            && str_contains($request['q'], 'São Paulo'));
    }

    public function test_the_address_preview_needs_the_city(): void
    {
        Http::fake();
        $this->actingAsUser();

        $this->postJson('/api/location/geocode', $this->addressPayload(['city_name' => '', 'city_uf' => 'XX']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['city_name', 'city_uf']);

        Http::assertNothingSent();
    }

    public function test_the_address_preview_says_when_nothing_was_found(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(['items' => []])]);
        $this->actingAsUser();

        $this->postJson('/api/location/geocode', $this->addressPayload())->assertStatus(404);
    }

    public function test_the_address_preview_reports_an_unreachable_geocoder(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::failedConnection()]);
        $this->actingAsUser();

        $this->postJson('/api/location/geocode', $this->addressPayload())
            ->assertStatus(503)
            ->assertJsonPath('error', 'geocoding_unavailable');
    }

    public function test_the_address_preview_reports_a_missing_key_without_calling_out(): void
    {
        config()->set('services.here.api_key', null);
        Http::fake();
        $this->actingAsUser();

        $this->postJson('/api/location/geocode', $this->addressPayload())
            ->assertStatus(503)
            ->assertJsonPath('error', 'geocoding_unavailable');

        Http::assertNothingSent();
    }
}
