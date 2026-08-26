<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\PriceType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ServicesControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_service_and_its_advertisement(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        Sanctum::actingAs($user, ['auth_token']);

        $payload = [
            'city_id' => $city->id,
            'title' => 'Serviço de limpeza',
            'description' => 'Limpeza residencial completa',
            'status' => AdvertisementStatus::ACTIVE->value,
            'category' => 'Limpeza',
            'price' => 180.50,
            'price_type' => PriceType::FIXED->value,
        ];

        $response = $this->postJson('/api/services', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Serviço criado com sucesso');

        $this->assertDatabaseHas('advertisements', [
            'title' => 'Serviço de limpeza',
            'city_id' => $city->id,
            'created_by' => $user->id,
        ]);

        $this->assertDatabaseHas('services', [
            'category' => 'Limpeza',
            'price' => '180.50',
            'created_by' => $user->id,
        ]);
    }

    public function test_it_updates_a_service_and_its_advertisement_for_the_owner(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'Rio de Janeiro',
            'state' => 'Rio de Janeiro',
            'acronym' => 'RJ',
        ]);

        Sanctum::actingAs($user, ['auth_token']);

        $advertisement = Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Título antigo',
            'description' => 'Descrição antiga',
            'status' => AdvertisementStatus::PENDING->value,
            'type' => AdvertisementType::SERVICE->value,
        ]);

        $service = Service::create([
            'advertisement_id' => $advertisement->id,
            'created_by' => $user->id,
            'category' => 'Consultoria',
            'price' => 250.00,
            'price_type' => PriceType::PER_HOUR->value,
        ]);

        $response = $this->putJson('/api/services/' . $service->id, [
            'city_id' => $city->id,
            'title' => 'Título atualizado',
            'description' => 'Descrição atualizada',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::SERVICE->value,
            'category' => 'Reparos',
            'price' => 320.75,
            'price_type' => PriceType::FIXED->value,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Serviço e anúncio atualizados com sucesso');

        $this->assertDatabaseHas('advertisements', [
            'id' => $advertisement->id,
            'title' => 'Título atualizado',
            'status' => AdvertisementStatus::ACTIVE->value,
        ]);

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'category' => 'Reparos',
            'price' => '320.75',
        ]);
    }
}
