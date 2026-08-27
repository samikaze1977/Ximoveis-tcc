<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdvertisementsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_all_advertisements_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        Sanctum::actingAs($user, ['auth_token']);

        Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Anúncio 1',
            'description' => 'Primeiro anúncio',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Anúncio 2',
            'description' => 'Segundo anúncio',
            'status' => AdvertisementStatus::PENDING->value,
            'type' => AdvertisementType::SERVICE->value,
        ]);

        $response = $this->getJson('/api/advertisements/all/' . $user->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'created_by', 'city_id', 'title', 'type']
                ]
            ])
            ->assertJsonFragment(['created_by' => $user->id]);

        $this->assertCount(2, $response->json('data'));
    }

    public function test_it_lists_only_property_advertisements_for_the_user(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'Curitiba',
            'state' => 'Paraná',
            'acronym' => 'PR',
        ]);

        Sanctum::actingAs($user, ['auth_token']);

        Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Imóvel 1',
            'description' => 'Casa',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Serviço 1',
            'description' => 'Limpeza',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::SERVICE->value,
        ]);

        $response = $this->getJson('/api/advertisements/properties/' . $user->id);

        $response->assertStatus(200);

        $this->assertCount(1, $response->json('data'));
        $this->assertSame(AdvertisementType::PROPERTY->value, $response->json('data.0.type'));
    }

    public function test_it_lists_only_service_advertisements_for_the_user(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'Rio de Janeiro',
            'state' => 'Rio de Janeiro',
            'acronym' => 'RJ',
        ]);

        Sanctum::actingAs($user, ['auth_token']);

        Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Imóvel 2',
            'description' => 'Apartamento',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Serviço 2',
            'description' => 'Pintura',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::SERVICE->value,
        ]);

        $response = $this->getJson('/api/advertisements/services/' . $user->id);

        $response->assertStatus(200);

        $this->assertCount(1, $response->json('data'));
        $this->assertSame(AdvertisementType::SERVICE->value, $response->json('data.0.type'));
    }
}
