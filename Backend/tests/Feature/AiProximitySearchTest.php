<?php

namespace Tests\Feature;

use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * "Casa perto da praia" com o Mapbox desligado: o mapa do OpenStreetMap
 * confirma quem tem coordenadas, a descrição confirma o que o anunciante
 * declarou, e o que não passa por nenhum dos dois fica de fora.
 */
class AiProximitySearchTest extends TestCase
{
    use RefreshDatabase;

    private const GEMINI = 'https://generativelanguage.googleapis.com/*';

    private const OVERPASS = 'https://overpass.test/*';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.google_gemini.key', 'test-gemini-key');
        config()->set('services.mapbox.nearby_enabled', false);
        config()->set('services.overpass.enabled', true);
        config()->set('services.overpass.url', 'https://overpass.test/api/interpreter');

        Sanctum::actingAs(User::factory()->create(), ['auth_token']);
    }

    private function house(string $title, string $description, ?array $coordinates): Advertisement
    {
        $ad = Advertisement::factory()->create([
            'title' => $title,
            'description' => $description,
            'city_id' => City::factory(),
        ]);
        Property::factory()->create([
            'advertisement_id' => $ad->id,
            'property_type' => PropertyType::HOUSE,
            'business_type' => BusinessType::SALE,
            'coordinates' => $coordinates,
        ]);

        return $ad;
    }

    private static function geminiAsksForBeach(): array
    {
        return ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
            'filters' => ['property_type' => 'House'],
            'nearby_place' => ['keyword' => 'praia', 'type' => 'beach', 'radius' => 1000],
            'unsupported_criteria' => [],
        ])]]]]]];
    }

    public function test_map_and_description_each_confirm_proximity_and_the_rest_is_left_out(): void
    {
        $onShore = $this->house('Casa em Santos', 'Casa térrea com quintal.', [-23.9690, -46.3400]);
        $declared = $this->house('Casa perto da praia', 'A 5 minutos a pé da praia.', null);
        $inland = $this->house('Casa em Campinas', 'Casa com pomar e lareira.', [-22.8826, -46.9716]);

        Http::fake([
            self::GEMINI => Http::response(self::geminiAsksForBeach()),
            //uma orla ~110 m ao sul da casa de Santos, e nada perto de Campinas
            self::OVERPASS => Http::response(['elements' => [[
                'type' => 'way',
                'geometry' => [['lat' => -23.9700, 'lon' => -46.3500], ['lat' => -23.9700, 'lon' => -46.3300]],
            ]]]),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto da praia'])->assertOk();

        $ids = array_column($response->json('advertisements'), 'id');
        sort($ids);
        $this->assertSame([$onShore->id, $declared->id], $ids);
        $this->assertNotContains($inland->id, $ids);
        $response->assertJsonPath('proximity.label', 'praia')
            ->assertJsonPath('proximity.sources.'.$onShore->id, 'map')
            ->assertJsonPath('proximity.sources.'.$declared->id, 'description');

        //uma consulta só ao mapa, para os dois imóveis com coordenadas
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'overpass.test')
            && str_contains($request['data'], 'natural')
            && str_contains($request['data'], 'around:1000,-23.969,-46.34'));
    }

    public function test_when_the_map_fails_it_falls_back_to_the_description_and_says_so(): void
    {
        $declared = $this->house('Casa pé na areia', 'Frente para o mar.', [-23.4481, -45.0686]);
        $this->house('Casa no interior', 'Casa ampla.', [-22.8826, -46.9716]);

        Http::fake([
            self::GEMINI => Http::response(self::geminiAsksForBeach()),
            self::OVERPASS => Http::response('Too busy', 503),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto da praia'])->assertOk();

        $this->assertSame([$declared->id], array_column($response->json('advertisements'), 'id'));
        $this->assertStringContainsString('não respondeu', implode(' ', $response->json('unsupported_criteria')));
    }

    public function test_places_outside_the_catalog_are_searched_with_the_ai_tags(): void
    {
        $near = $this->house('Casa tranquila', 'Rua sem saída.', [-23.5500, -46.6300]);
        $this->house('Casa longe', 'Casa ampla.', [-22.8826, -46.9716]);

        Http::fake([
            self::GEMINI => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
                'filters' => ['property_type' => 'House'],
                'nearby_place' => [
                    'keyword' => 'cemitério', 'type' => 'cemetery', 'radius' => 500,
                    'osm_tags' => [['key' => 'landuse', 'value' => 'cemetery']], 'name' => null,
                ],
                'unsupported_criteria' => [],
            ])]]]]]]),
            self::OVERPASS => Http::response(['elements' => [[
                'type' => 'node', 'lat' => -23.5520, 'lon' => -46.6300,
            ]]]),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto de um cemitério'])->assertOk();

        $this->assertSame([$near->id], array_column($response->json('advertisements'), 'id'));
        $response->assertJsonPath('proximity.label', 'cemitério')
            ->assertJsonPath('proximity.sources.'.$near->id, 'map');
        Http::assertSent(fn ($request) => str_contains($request->url(), 'overpass.test')
            && str_contains($request['data'], 'nwr["landuse"="cemetery"](around:500,'));
    }

    public function test_with_a_google_key_the_map_check_uses_google_maps(): void
    {
        config()->set('services.google_places.key', 'test-google-key');
        $near = $this->house('Casa A', 'Casa ampla.', [-23.9690, -46.3400]);
        $far = $this->house('Casa B', 'Casa ampla.', [-22.8826, -46.9716]);

        Http::fake([
            self::GEMINI => Http::response(self::geminiAsksForBeach()),
            //a mesma praia de Santos para as duas: fica ~110 m da casa A e a mais
            //de 100 km da B. Quem decide "perto" é a distância medida aqui, não
            //o fato de o Google ter devolvido algo
            'https://places.googleapis.com/*' => Http::response(['places' => [[
                'location' => ['latitude' => -23.9700, 'longitude' => -46.3400],
            ]]]),
            self::OVERPASS => Http::response(['elements' => []]),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto da praia'])->assertOk();

        $this->assertSame([$near->id], array_column($response->json('advertisements'), 'id'));
        $response->assertJsonPath('proximity.sources.'.$near->id, 'map');
        $this->assertNotContains($far->id, array_column($response->json('advertisements'), 'id'));

        //uma consulta ao Google por imóvel, com o texto em português e a chave no cabeçalho
        Http::assertSent(fn ($request) => str_contains($request->url(), 'places.googleapis.com')
            && $request['textQuery'] === 'praia'
            && $request->hasHeader('X-Goog-Api-Key', 'test-google-key')
            && $request->hasHeader('X-Goog-FieldMask', 'places.location'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'overpass.test'));
    }

    public function test_when_google_fails_openstreetmap_takes_over(): void
    {
        config()->set('services.google_places.key', 'test-google-key');
        $onShore = $this->house('Casa em Santos', 'Casa térrea.', [-23.9690, -46.3400]);

        Http::fake([
            self::GEMINI => Http::response(self::geminiAsksForBeach()),
            'https://places.googleapis.com/*' => Http::response(['error' => ['status' => 'PERMISSION_DENIED']], 403),
            self::OVERPASS => Http::response(['elements' => [[
                'type' => 'way',
                'geometry' => [['lat' => -23.9700, 'lon' => -46.3500], ['lat' => -23.9700, 'lon' => -46.3300]],
            ]]]),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto da praia'])->assertOk();

        $this->assertSame([$onShore->id], array_column($response->json('advertisements'), 'id'));
        $this->assertStringContainsString('Google Maps não respondeu', implode(' ', $response->json('unsupported_criteria')));
    }

    public function test_coordinates_and_address_never_leave_the_api(): void
    {
        $this->house('Casa perto da praia', 'Na orla.', [-23.9690, -46.3400]);

        Http::fake([
            self::GEMINI => Http::response(self::geminiAsksForBeach()),
            self::OVERPASS => Http::response(['elements' => []]),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto da praia'])->assertOk();

        $this->assertArrayNotHasKey('coordinates', $response->json('data.0'));
        $this->assertArrayNotHasKey('address', $response->json('data.0'));
        $this->assertArrayNotHasKey('advertisement', $response->json('data.0'));
    }
}
