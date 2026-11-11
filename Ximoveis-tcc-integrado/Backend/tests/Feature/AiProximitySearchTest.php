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

class AiProximitySearchTest extends TestCase
{
    use RefreshDatabase;

    private const GEMINI = 'https://generativelanguage.googleapis.com/*';

    private const HERE_DISCOVER = 'https://discover.search.hereapi.com/v1/discover*';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.google_gemini.key', 'test-gemini-key');
        config()->set('services.here.api_key', 'test-here-key');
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
            'latitude' => $coordinates[0] ?? null,
            'longitude' => $coordinates[1] ?? null,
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

    private static function hereItems(array $points): array
    {
        return ['items' => array_map(fn ($point) => [
            'title' => 'Ponto de interesse',
            'position' => ['lat' => $point[0], 'lng' => $point[1]],
        ], $points)];
    }

    public function test_here_and_description_confirm_proximity_and_other_properties_are_excluded(): void
    {
        $onShore = $this->house('Casa em Santos', 'Casa térrea com quintal.', [-23.9690, -46.3400]);
        $declared = $this->house('Casa perto da praia', 'A 5 minutos a pé da praia.', null);
        $inland = $this->house('Casa em Campinas', 'Casa com pomar e lareira.', [-22.8826, -46.9716]);

        Http::fake([
            self::GEMINI => Http::response(self::geminiAsksForBeach()),
            self::HERE_DISCOVER => Http::response(self::hereItems([[-23.9700, -46.3400]])),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto da praia'])->assertOk();

        $ids = array_column($response->json('advertisements'), 'id');
        sort($ids);
        $this->assertSame([$onShore->id, $declared->id], $ids);
        $this->assertNotContains($inland->id, $ids);
        $response->assertJsonPath('proximity.0.label', 'praia')
            ->assertJsonPath('proximity.0.sources.'.$onShore->id, 'map')
            ->assertJsonPath('proximity.0.sources.'.$declared->id, 'description');

        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'discover.search.hereapi.com')
            && $request['q'] === 'praia'
            && $request['apiKey'] === 'test-here-key'
            && str_contains($request['in'], 'circle:')
            && str_contains($request['in'], ';r=1000'));
    }

    public function test_when_here_fails_it_falls_back_to_the_advertisement_text_and_warns(): void
    {
        $declared = $this->house('Casa pé na areia', 'Frente para o mar.', [-23.4481, -45.0686]);
        $this->house('Casa no interior', 'Casa ampla.', [-22.8826, -46.9716]);

        Http::fake([
            self::GEMINI => Http::response(self::geminiAsksForBeach()),
            self::HERE_DISCOVER => Http::response('Service unavailable', 503),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto da praia'])->assertOk();

        $this->assertSame([$declared->id], array_column($response->json('advertisements'), 'id'));
        $this->assertStringContainsString('HERE não respondeu', implode(' ', $response->json('notes')));
    }

    public function test_custom_ai_poi_is_searched_as_a_free_text_here_query(): void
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
            self::HERE_DISCOVER => Http::response(self::hereItems([[-23.5520, -46.6300]])),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto de um cemitério'])->assertOk();

        $this->assertSame([$near->id], array_column($response->json('advertisements'), 'id'));
        $response->assertJsonPath('proximity.0.label', 'cemitério')
            ->assertJsonPath('proximity.0.sources.'.$near->id, 'map');
        Http::assertSent(fn ($request) => str_contains($request->url(), 'discover.search.hereapi.com')
            && $request['q'] === 'cemitério'
            && $request['in'] === 'circle:-23.55,-46.63;r=500');
    }

    public function test_every_proximity_criterion_must_match(): void
    {
        $coast = $this->house('Casa em Santos', 'Casa térrea.', [-23.9690, -46.3400]);
        $inland = $this->house('Casa no Tatuapé', 'Casa térrea.', [-23.5401, -46.5763]);

        Http::fake([
            self::GEMINI => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
                'filters' => ['property_type' => 'House'],
                'nearby_places' => [
                    ['keyword' => 'academia', 'type' => 'gym', 'radius' => 10000],
                    ['keyword' => 'praia', 'type' => 'beach', 'radius' => 1000],
                ],
                'unsupported_criteria' => [],
            ])]]]]]]),
            self::HERE_DISCOVER => function ($request) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
                preg_match('/^circle:([^,]+),([^;]+);r=(\d+)$/', $query['in'] ?? '', $matches);
                $point = [(float) ($matches[1] ?? 0), (float) ($matches[2] ?? 0)];
                if ($query['q'] === 'academia' || str_starts_with($query['in'], 'circle:-23.969')) {
                    return Http::response(self::hereItems([$point]));
                }

                return Http::response(['items' => []]);
            },
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'Casa com academia e praia perto'])->assertOk();

        $this->assertSame([$coast->id], array_column($response->json('advertisements'), 'id'));
        $this->assertNotContains($inland->id, array_column($response->json('advertisements'), 'id'));
        $response->assertJsonPath('proximity.0.label', 'academia')
            ->assertJsonPath('proximity.1.label', 'praia')
            ->assertJsonPath('proximity.1.sources.'.$coast->id, 'map');
    }

    public function test_a_radius_above_the_limit_is_reduced_and_the_user_is_told(): void
    {
        $this->house('Casa', 'Casa perto da praia.', null);

        Http::fake([
            self::GEMINI => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
                'filters' => ['property_type' => 'House'],
                'nearby_places' => [['keyword' => 'praia', 'type' => 'beach', 'radius' => 30000]],
                'unsupported_criteria' => [],
            ])]]]]]]),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa a 30 km da praia'])->assertOk();

        $response->assertJsonPath('proximity.0.radius', 10000);
        $this->assertStringContainsString('limitada a 10 km (pedido: 30 km)', implode(' ', $response->json('notes')));
    }

    public function test_coordinates_and_address_never_leave_the_api(): void
    {
        $this->house('Casa perto da praia', 'Na orla.', [-23.9690, -46.3400]);

        Http::fake([
            self::GEMINI => Http::response(self::geminiAsksForBeach()),
            self::HERE_DISCOVER => Http::response(['items' => []]),
        ]);

        $response = $this->postJson('/api/properties/ai-search', ['text' => 'casa perto da praia'])->assertOk();

        $this->assertArrayNotHasKey('latitude', $response->json('data.0'));
        $this->assertArrayNotHasKey('longitude', $response->json('data.0'));
        $this->assertArrayNotHasKey('address', $response->json('data.0'));
        $this->assertArrayNotHasKey('advertisement', $response->json('data.0'));
    }
}
