<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\ContactType;
use App\Enum\MediaType;
use App\Enum\PriceType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Contact;
use App\Models\Media;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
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
            'contacts' => [[
                'contact_type' => ContactType::PHONE->value,
                'contact_name' => 'Atendimento',
                'contact_value' => '(11) 3333-4444',
                'order' => 1,
            ]],
            'medias' => [
                UploadedFile::fake()->create('servico-limpeza.jpg', 1024, 'image/jpeg'),
            ],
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
        ]);

        $advertisement = Advertisement::where('title', 'Serviço de limpeza')->first();
        $this->assertNotNull($advertisement);
        $this->assertDatabaseHas('contacts', [
            'advertisement_id' => $advertisement->id,
            'contact_type' => ContactType::PHONE->value,
            'contact_name' => 'Atendimento',
            'contact_value' => '(11) 3333-4444',
        ]);
        $this->assertEquals(1, Contact::where('advertisement_id', $advertisement->id)->count());
        $this->assertDatabaseHas('medias', [
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::IMAGE->value,
        ]);
        $this->assertEquals(1, Media::where('advertisement_id', $advertisement->id)->count());
        $this->assertStringContainsString('/storage/', Media::where('advertisement_id', $advertisement->id)->first()->url);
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

    public function test_it_filters_services_by_price_category_price_type_and_location(): void
    {
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement = Advertisement::create([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Limpeza residencial',
            'description' => 'Limpeza completa',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::SERVICE->value,
        ]);

        $service = Service::create([
            'advertisement_id' => $advertisement->id,
            'category' => 'Limpeza',
            'price' => 180.50,
            'price_type' => PriceType::FIXED->value,
        ]);

        $response = $this->getJson('/api/services?min_price=100&max_price=200&category=Limpeza&price_type=Fixed&location=São%20Paulo&status=Active');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $service->id);
    }

    public function test_it_searches_services_from_natural_language_using_gemini(): void
    {
        config()->set('services.google_gemini.key', 'test-gemini-key');

        $city = City::create([
            'name' => 'Rio de Janeiro',
            'state' => 'Rio de Janeiro',
            'acronym' => 'RJ',
        ]);

        $advertisement = Advertisement::create([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Eletricista residencial',
            'description' => 'Manutenção elétrica',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::SERVICE->value,
        ]);

        $service = Service::create([
            'advertisement_id' => $advertisement->id,
            'category' => 'Eletricista',
            'price' => 150.00,
            'price_type' => PriceType::PER_HOUR->value,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'filters' => [
                                    'max_price' => 200,
                                    'category' => 'Eletricista',
                                    'price_type' => 'Per Hour',
                                    'location' => 'Rio de Janeiro',
                                ],
                                'unsupported_criteria' => ['atendimento imediato'],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->postJson('/api/services/ai-search', [
            'text' => 'Preciso de um eletricista por até R$ 200 por hora no Rio de Janeiro, com atendimento imediato.',
        ]);

        $response->assertOk()
            ->assertJsonPath('filters.max_price', 200)
            ->assertJsonPath('filters.category', 'Eletricista')
            ->assertJsonPath('filters.price_type', 'Per Hour')
            ->assertJsonPath('unsupported_criteria.0', 'atendimento imediato')
            ->assertJsonPath('data.0.id', $service->id);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'generativelanguage.googleapis.com'));
    }

    public function test_it_searches_services_using_real_gemini_api(): void
    {
        if (filter_var(env('RUN_GEMINI_INTEGRATION_TESTS', false), FILTER_VALIDATE_BOOL) !== true) {
            $this->markTestSkipped('Teste de integração real do Gemini desativado.');
        }

        $this->assertNotEmpty(config('services.google_gemini.key'), 'GOOGLE_GEMINI_API_KEY não está configurada.');

        $city = City::create([
            'name' => 'Rio de Janeiro',
            'state' => 'Rio de Janeiro',
            'acronym' => 'RJ',
        ]);

        $advertisement = Advertisement::create([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Eletricista residencial',
            'description' => 'Manutenção elétrica residencial',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::SERVICE->value,
        ]);

        $service = Service::create([
            'advertisement_id' => $advertisement->id,
            'category' => 'Eletricista',
            'price' => 150.00,
            'price_type' => PriceType::PER_HOUR->value,
        ]);

        $response = $this->postJson('/api/services/ai-search', [
            'text' => 'Preciso de um serviço de eletricista por até R$ 200 por hora no Rio de Janeiro.',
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

        $this->assertLessThanOrEqual(200, (float) $response->json('filters.max_price'));
        $this->assertSame('Per Hour', $response->json('filters.price_type'));
        $this->assertContains($service->id, array_column($response->json('data'), 'id'));
    }
}
