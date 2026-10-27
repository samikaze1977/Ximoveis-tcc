<?php

namespace Tests\Feature;

use App\Enum\AmbientType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Formulário de anúncio reformado: cidade digitada (nome + UF, conferida no
 * IBGE), endereço em partes, campos que dependem do tipo de imóvel,
 * condomínio/IPTU e as rotas de apoio (CEP e sugestões de cidade).
 */
class AdvertisementFormTest extends TestCase
{
    use RefreshDatabase;

    private const IBGE = 'servicodados.ibge.gov.br/*';

    private const VIACEP = 'viacep.com.br/*';

    private function actingAsUser(): User
    {
        $user = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken);

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'ad_type' => 'sale',
            'title' => 'Casa com quintal',
            'city_name' => 'São Paulo',
            'city_uf' => 'SP',
            'price' => 850000,
            'property_type' => 'House',
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 1,
            'area' => 140,
            'neighborhood' => 'Butantã',
            'street' => 'Rua Alvarenga',
            'number' => '1200',
        ], $overrides);
    }

    private static function municipalities(string ...$names): array
    {
        return array_map(fn ($name) => ['id' => 1, 'nome' => $name], $names);
    }

    // --- cidade digitada -------------------------------------------------------

    public function test_a_typed_city_reuses_the_existing_one_ignoring_case_and_accents(): void
    {
        Http::fake();
        $city = City::factory()->create(['name' => 'São Paulo', 'state' => 'São Paulo', 'acronym' => 'SP']);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['city_name' => '  sao paulo ']))->assertStatus(201);

        $this->assertSame($city->id, Advertisement::sole()->city_id);
        $this->assertDatabaseCount('cities', 1);
        Http::assertNothingSent();
    }

    public function test_a_new_city_is_created_with_the_official_ibge_name(): void
    {
        Http::fake([self::IBGE => Http::response(self::municipalities('Campinas', 'São José dos Campos'))]);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['city_name' => 'sao jose dos campos']))->assertStatus(201);

        $city = Advertisement::sole()->city;
        $this->assertSame('São José dos Campos', $city->name);
        $this->assertSame('SP', $city->acronym);
        $this->assertSame('São Paulo', $city->state);
    }

    public function test_a_city_unknown_to_the_ibge_is_refused(): void
    {
        Http::fake([self::IBGE => Http::response(self::municipalities('Campinas'))]);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['city_name' => 'Cidade Inventada']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('city_name');

        $this->assertDatabaseCount('advertisements', 0);
        $this->assertDatabaseCount('cities', 0);
    }

    public function test_an_unreachable_ibge_does_not_block_publishing(): void
    {
        Http::fake([self::IBGE => Http::failedConnection()]);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['city_name' => 'Holambra']))->assertStatus(201);

        $this->assertSame('Holambra', Advertisement::sole()->city->name);
    }

    public function test_the_city_needs_a_valid_uf(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['city_uf' => 'XX']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('city_uf');
    }

    // --- endereço e campos por tipo --------------------------------------------

    public function test_the_address_is_stored_in_parts_and_as_one_line(): void
    {
        Http::fake();
        City::factory()->create(['name' => 'São Paulo', 'acronym' => 'SP']);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['complement' => 'casa 2']))->assertStatus(201);

        $property = Advertisement::sole()->property;
        $this->assertSame('Rua Alvarenga', $property->street);
        $this->assertSame('1200', $property->number);
        $this->assertSame('casa 2', $property->complement);
        //a linha única continua servindo à busca por texto
        $this->assertSame('Rua Alvarenga, 1200 - casa 2', $property->address);
    }

    public function test_land_does_not_ask_for_rooms_or_parking(): void
    {
        Http::fake();
        City::factory()->create(['name' => 'São Paulo', 'acronym' => 'SP']);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload([
            'property_type' => 'Land',
            'rooms' => null,
            'bathrooms' => null,
            'parking' => null,
            'floor' => 3,
        ]))->assertStatus(201);

        $property = Advertisement::sole()->property;
        $this->assertSame([0, 0, 0], [$property->rooms, $property->bathrooms, $property->parking]);
        $this->assertNull($property->floor);
    }

    public function test_a_house_still_requires_rooms(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['rooms' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('rooms');
    }

    public function test_floor_is_kept_only_for_apartments_and_commercial(): void
    {
        Http::fake();
        City::factory()->create(['name' => 'São Paulo', 'acronym' => 'SP']);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['property_type' => 'House', 'floor' => 2]))->assertStatus(201);
        $this->postJson('/api/advertisements', $this->payload(['property_type' => 'Apartment', 'floor' => 7]))->assertStatus(201);

        $floors = Advertisement::with('property')->orderBy('id')->get()->pluck('property.floor')->all();
        $this->assertSame([null, 7], $floors);
    }

    public function test_the_ambient_only_matters_for_rent(): void
    {
        Http::fake();
        City::factory()->create(['name' => 'São Paulo', 'acronym' => 'SP']);
        $this->actingAsUser();

        //na venda um "quarto privativo" enviado é ignorado
        $this->postJson('/api/advertisements', $this->payload(['ambient_type' => 'Private']))->assertStatus(201);
        //no aluguel ele é obrigatório e vale
        $this->postJson('/api/advertisements', $this->payload(['ad_type' => 'rent', 'price' => 1500]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('ambient_type');
        $this->postJson('/api/advertisements', $this->payload(['ad_type' => 'rent', 'price' => 1500, 'ambient_type' => 'Private']))
            ->assertStatus(201);

        $ambients = Advertisement::with('property')->orderBy('id')->get()->pluck('property.ambient_type')->all();
        $this->assertSame([AmbientType::WHOLE, AmbientType::PRIVATE], $ambients);
    }

    public function test_the_area_is_required(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload(['area' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('area');
    }

    public function test_condominium_and_property_tax_are_stored_and_shown(): void
    {
        Http::fake();
        City::factory()->create(['name' => 'São Paulo', 'acronym' => 'SP']);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', $this->payload([
            'price_condominium' => 650,
            'price_urban_property_tax' => 120.5,
        ]))->assertStatus(201);

        $this->getJson('/api/advertisements/'.Advertisement::sole()->id)
            ->assertJsonPath('data.price_condominium', 650)
            ->assertJsonPath('data.price_urban_property_tax', 120.5);
    }

    public function test_a_service_only_needs_city_and_uf(): void
    {
        Http::fake();
        City::factory()->create(['name' => 'São Paulo', 'acronym' => 'SP']);
        $this->actingAsUser();

        $this->postJson('/api/advertisements', [
            'ad_type' => 'service',
            'title' => 'Faxina residencial',
            'city_name' => 'São Paulo',
            'city_uf' => 'SP',
            'price' => 90,
            'category' => 'Limpeza',
            'price_unit' => 'por hora',
        ])->assertStatus(201);
    }

    // --- edição ----------------------------------------------------------------

    public function test_the_edit_form_receives_the_city_and_address_parts(): void
    {
        Http::fake();
        City::factory()->create(['name' => 'São Paulo', 'acronym' => 'SP']);
        $user = $this->actingAsUser();
        $this->postJson('/api/advertisements', $this->payload(['complement' => 'casa 2', 'price_condominium' => 300]))->assertStatus(201);

        $this->getJson('/api/advertisements/'.Advertisement::sole()->id.'/edit')
            ->assertJsonPath('data.city_name', 'São Paulo')
            ->assertJsonPath('data.city_uf', 'SP')
            ->assertJsonPath('data.street', 'Rua Alvarenga')
            ->assertJsonPath('data.number', '1200')
            ->assertJsonPath('data.complement', 'casa 2')
            ->assertJsonPath('data.price_condominium', 300);
    }

    public function test_the_city_can_be_changed_by_name_when_editing(): void
    {
        Http::fake([self::IBGE => Http::response(self::municipalities('Niterói'))]);
        City::factory()->create(['name' => 'São Paulo', 'acronym' => 'SP']);
        $this->actingAsUser();
        $this->postJson('/api/advertisements', $this->payload())->assertStatus(201);
        $advertisement = Advertisement::sole();

        $this->putJson("/api/advertisements/{$advertisement->id}", ['city_name' => 'niteroi', 'city_uf' => 'RJ'])
            ->assertStatus(200);

        $this->assertSame('Niterói', $advertisement->fresh()->city->name);
    }

    // --- rotas de apoio --------------------------------------------------------

    public function test_the_cep_fills_the_address(): void
    {
        Http::fake([self::VIACEP => Http::response([
            'cep' => '01310-200', 'logradouro' => 'Avenida Paulista', 'bairro' => 'Bela Vista',
            'localidade' => 'São Paulo', 'uf' => 'SP',
        ])]);

        $this->getJson('/api/location/cep/01310-200')
            ->assertOk()
            ->assertExactJson(['data' => [
                'street' => 'Avenida Paulista', 'neighborhood' => 'Bela Vista', 'city' => 'São Paulo', 'uf' => 'SP',
            ]]);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/01310200/json/'));
    }

    public function test_an_unknown_cep_answers_404(): void
    {
        Http::fake([self::VIACEP => Http::response(['erro' => true])]);

        $this->getJson('/api/location/cep/99999999')->assertStatus(404);
    }

    public function test_a_malformed_cep_is_refused_without_calling_viacep(): void
    {
        Http::fake();

        $this->getJson('/api/location/cep/123')->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_an_unreachable_viacep_answers_503(): void
    {
        Http::fake([self::VIACEP => Http::failedConnection()]);

        $this->getJson('/api/location/cep/01310200')->assertStatus(503);
    }

    public function test_city_suggestions_come_from_the_ibge_and_are_cached(): void
    {
        Http::fake([self::IBGE => Http::response(self::municipalities('Santos', 'Campinas'))]);

        $this->getJson('/api/location/cities?uf=sp')->assertExactJson(['data' => ['Campinas', 'Santos']]);
        $this->getJson('/api/location/cities?uf=SP')->assertExactJson(['data' => ['Campinas', 'Santos']]);

        Http::assertSentCount(1);
    }

    public function test_city_suggestions_are_empty_when_the_ibge_is_down(): void
    {
        Http::fake([self::IBGE => Http::response('', 500)]);

        $this->getJson('/api/location/cities?uf=SP')->assertOk()->assertExactJson(['data' => []]);
    }
}
