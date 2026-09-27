<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\User;
use App\Services\AdvertisementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdvertisementsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_only_active_advertisements_of_a_user(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        Sanctum::actingAs($user, ['auth_token']);

        Advertisement::forceCreate([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Anúncio 1',
            'description' => 'Primeiro anúncio',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Advertisement::forceCreate([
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
                    '*' => ['id', 'kind', 'title', 'type', 'location']
                ]
            ])
            ->assertJsonPath('data.0.title', 'Anúncio 1');

        //a rota é pública: o anúncio pendente não pode aparecer
        $this->assertCount(1, $response->json('data'));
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

        Advertisement::forceCreate([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Imóvel 1',
            'description' => 'Casa',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Advertisement::forceCreate([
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

        Advertisement::forceCreate([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Imóvel 2',
            'description' => 'Apartamento',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Advertisement::forceCreate([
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

    public function test_it_generates_an_ad_description_from_user_data_using_gemini_via_route(): void
    {
        config()->set('services.google_gemini.key', 'test-gemini-key');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => [
                        'parts' => [[
                            'text' => 'Apartamento em Belo Horizonte com 3 quartos, 2 banheiros e área de 92 m². Excelente para morar com conforto e praticidade, com localização privilegiada e acabamento moderno.',
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user, ['auth_token']);

        $response = $this->postJson('/api/advertisements/generate-description', [
            'title' => 'Apartamento em Belo Horizonte',
            'type' => AdvertisementType::PROPERTY->value,
            'city' => 'Belo Horizonte',
            'business_type' => 'venda',
            'property_type' => 'apartamento',
            'price' => 420000,
            'area' => 92,
            'rooms' => 3,
            'bathrooms' => 2,
            'neighborhood' => 'Centro',
            'features' => ['piscina', 'garagem'],
            'highlights' => 'localização boa',
        ]);

        $response->assertOk()
            ->assertJsonPath('description', 'Apartamento em Belo Horizonte com 3 quartos, 2 banheiros e área de 92 m². Excelente para morar com conforto e praticidade, com localização privilegiada e acabamento moderno.');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'generativelanguage.googleapis.com'));
    }
}
