<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\HereMapsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class HereMapsClientTest extends TestCase
{
    use RefreshDatabase;

    private const DISCOVER = 'https://discover.search.hereapi.com/v1/discover*';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.here.api_key', 'test-here-key');
    }

    public function test_it_searches_for_pois_within_the_requested_circle(): void
    {
        Http::fake([self::DISCOVER => Http::response(['items' => [[
            'title' => 'Escola Municipal',
            'position' => ['lat' => -19.9167, 'lng' => -43.9345],
            'categories' => [['name' => 'School']],
        ]]])]);

        $result = app(HereMapsClient::class)->searchNearby(
            latitude: -19.9167,
            longitude: -43.9345,
            keyword: 'escola',
            radius: 1000,
            type: 'school',
            maxResults: 5,
        );

        $this->assertSame('OK', $result['status']);
        $this->assertSame('Escola Municipal', $result['results'][0]['properties']['name']);
        $this->assertSame('School', $result['results'][0]['properties']['category']);
        $this->assertSame([-43.9345, -19.9167], $result['results'][0]['geometry']['coordinates']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'discover.search.hereapi.com')
            && $request['q'] === 'escola'
            && $request['in'] === 'circle:-19.9167,-43.9345;r=1000'
            && $request['apiKey'] === 'test-here-key'
            && $request['lang'] === 'pt-BR');
    }

    public function test_the_nearby_places_endpoint_uses_here(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['auth_token']);
        Http::fake([self::DISCOVER => Http::response(['items' => [[
            'title' => 'Escola Municipal',
            'position' => ['lat' => -19.9167, 'lng' => -43.9345],
        ]]])]);

        $this->getJson('/api/places/nearby?latitude=-19.9167&longitude=-43.9345&keyword=escola')
            ->assertOk()
            ->assertJsonPath('results.0.properties.name', 'Escola Municipal');
    }

    public function test_it_checks_nearby_pois_for_multiple_property_coordinates(): void
    {
        Http::fake([self::DISCOVER => Http::response(['items' => [[
            'position' => ['lat' => -23.5613, 'lng' => -46.6560],
        ]]])]);

        $results = app(HereMapsClient::class)->anyNearby('farmácia', [
            [-23.5613, -46.6560],
            [-22.8826, -46.9716],
        ], 1000);

        $this->assertSame([true, false], array_values($results));
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['q'] === 'farmácia'
            && str_contains($request['in'], 'r=1000'));
    }

    public function test_missing_api_key_is_an_explicit_failure(): void
    {
        config()->set('services.here.api_key', null);

        $this->expectExceptionMessage('HERE_API_KEY');
        app(HereMapsClient::class)->searchNearby(-23.56, -46.65, 'escola');
    }

    public function test_connection_errors_do_not_log_the_api_key(): void
    {
        Log::spy();
        Http::fake([self::DISCOVER => Http::failedConnection()]);

        try {
            app(HereMapsClient::class)->searchNearby(-23.56, -46.65, 'escola');
            $this->fail('Esperava uma falha de conexão.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('não respondeu', $exception->getMessage());
        }

        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($message) => str_contains($message, 'HERE Search')
                && ! str_contains($message, 'test-here-key'));
    }
}
