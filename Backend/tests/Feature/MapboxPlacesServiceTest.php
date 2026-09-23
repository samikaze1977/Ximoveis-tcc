<?php

namespace Tests\Feature;

use App\Services\MapboxPlacesService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MapboxPlacesServiceTest extends TestCase
{
    public function test_it_searches_nearby_places_using_the_mapbox_search_api(): void
    {
        config()->set('services.mapbox.access_token', 'test-mapbox-token');

        Http::fake([
            'https://api.mapbox.com/search/searchbox/v1/nearby*' => Http::response([
                'features' => [
                    [
                        'properties' => [
                            'name' => 'Escola Municipal',
                            'category' => 'school',
                        ],
                        'geometry' => [
                            'coordinates' => [-43.9345, -19.9167],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = new MapboxPlacesService();
        $response = $service->searchNearby(
            latitude: -19.9167,
            longitude: -43.9345,
            keyword: 'escola',
            radius: 1000,
            type: 'school',
            maxResults: 5,
        );

        $this->assertSame('OK', $response['status']);
        $this->assertSame('Escola Municipal', $response['results'][0]['properties']['name']);
        $this->assertSame('school', $response['results'][0]['properties']['category']);

        Http::assertSent(function ($request) {
            $url = $request->url();

            return str_contains($url, 'api.mapbox.com/search/searchbox/v1/nearby')
                && str_contains($url, 'latitude=-19.9167')
                && str_contains($url, 'longitude=-43.9345')
                && str_contains($url, 'radius=1000')
                && str_contains($url, 'query=escola')
                && str_contains($url, 'access_token=test-mapbox-token');
        });
    }
}
