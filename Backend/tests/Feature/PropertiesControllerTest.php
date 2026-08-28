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

        $advertisement = Advertisement::create([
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

    public function test_geocoding_api(){
        $coordinates = PropertyService::getCoordinates('rua frederico trentini,299');

        assertEquals($coordinates, ['-22.711121', '-46.793483']);
    }
}
