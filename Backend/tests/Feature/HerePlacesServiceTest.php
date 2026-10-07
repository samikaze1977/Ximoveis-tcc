<?php

namespace Tests\Feature;

use App\Services\HerePlacesService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HerePlacesServiceTest extends TestCase
{
    public function test_it_searches_nearby_places_using_the_here_search_api(): void
    {
        config()->set('services.here.api_key', 'test-here-key');

        Http::fake([
            'https://discover.search.hereapi.com/v1/discover*' => Http::response([
                'items' => [
                    [
                        'title' => 'Escola Municipal',
                        'position' => [
                            'lat' => -19.9167,
                            'lng' => -43.9345,
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = new HerePlacesService();
        $response = $service->searchNearby(
            latitude: -19.9167,
            longitude: -43.9345,
            keyword: 'escola',
            radius: 1000,
            type: 'school',
            maxResults: 5,
        );
        $this->assertSame('OK', $response['status']);
        $this->assertSame('Escola Municipal', $response['results'][0]['title']);
        $this->assertSame(-19.9167, $response['results'][0]['position']['lat']);

        Http::assertSent(function ($request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_contains($request->url(), 'discover.search.hereapi.com/v1/discover')
                && ($query['at'] ?? null) === '-19.9167,-43.9345'
                && ($query['in'] ?? null) === 'circle:-19.9167,-43.9345;r=1000'
                && ($query['q'] ?? null) === 'escola'
                && ($query['apiKey'] ?? null) === 'test-here-key';
        });
    }
}
