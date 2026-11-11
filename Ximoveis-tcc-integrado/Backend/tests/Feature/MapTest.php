<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\LocationPrecision;
use App\Models\Advertisement;
use App\Models\Property;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\MapaCargaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Página "Mapa": a lista leve de pontos, o resumo sob demanda e a carga de
 * teste (seed + comando que apaga).
 */
class MapTest extends TestCase
{
    use RefreshDatabase;

    private function property(array $property = [], array $advertisement = []): Advertisement
    {
        $ad = Advertisement::factory()->create($advertisement);

        Property::factory()->create(array_merge([
            'advertisement_id' => $ad->id,
            'latitude' => -23.5614961,
            'longitude' => -46.6559677,
            'location_precision' => LocationPrecision::ENDERECO,
        ], $property));

        return $ad;
    }

    // --- pontos ----------------------------------------------------------------

    public function test_points_bring_only_what_draws_a_pin(): void
    {
        $ad = $this->property(['price' => 850000]);

        $point = $this->getJson('/api/map/points')->assertOk()->json('data.0');

        $this->assertSame(['id', 'lat', 'lng', 'price', 'approximate'], array_keys($point));
        $this->assertSame($ad->id, $point['id']);
        $this->assertEquals(850000, $point['price']);
        $this->assertFalse($point['approximate']);
    }

    public function test_points_are_rounded_to_about_100_meters(): void
    {
        $this->property();

        $point = $this->getJson('/api/map/points')->json('data.0');

        //o ponto exato (-23.5614961, -46.6559677) fica só na página de detalhes
        $this->assertSame(-23.561, $point['lat']);
        $this->assertSame(-46.656, $point['lng']);
        $this->assertStringNotContainsString('5614961', $this->getJson('/api/map/points')->getContent());
    }

    public function test_points_skip_inactive_ads_ads_without_coordinates_and_services(): void
    {
        $visible = $this->property();
        $this->property([], ['status' => AdvertisementStatus::PAUSED]);
        $this->property(['latitude' => null, 'longitude' => null, 'location_precision' => null]);
        $service = Advertisement::factory()->service()->create();
        Service::factory()->create(['advertisement_id' => $service->id]);

        $ids = array_column($this->getJson('/api/map/points')->json('data'), 'id');

        $this->assertSame([$visible->id], $ids);
    }

    public function test_points_skip_out_of_range_and_null_island_coordinates(): void
    {
        $valid = $this->property();
        $this->property(['latitude' => 95.0, 'longitude' => -46.6]);
        $this->property(['latitude' => -23.5, 'longitude' => 200.0]);
        $this->property(['latitude' => 0, 'longitude' => 0]);
        //latitude 0 sozinha é uma coordenada válida (a linha do Equador)
        $equator = $this->property(['latitude' => 0, 'longitude' => -50.1]);

        $ids = array_column($this->getJson('/api/map/points')->json('data'), 'id');

        $this->assertSame([$valid->id, $equator->id], $ids);
    }

    public function test_summaries_are_rate_limited(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/map/summaries?ids=1')->assertOk();
        }

        $this->getJson('/api/map/summaries?ids=1')->assertStatus(429);
    }

    public function test_postal_code_and_city_points_are_flagged_as_approximate(): void
    {
        $this->property(['location_precision' => LocationPrecision::CIDADE]);
        $this->property(['location_precision' => LocationPrecision::RUA]);

        $flags = array_column($this->getJson('/api/map/points')->json('data'), 'approximate');

        $this->assertSame([true, false], $flags);
    }

    // --- resumos ---------------------------------------------------------------

    public function test_summaries_bring_the_card_data_of_the_requested_ads(): void
    {
        $first = $this->property(['price' => 500000, 'rooms' => 3, 'area' => 90, 'neighborhood' => 'Bela Vista']);
        $second = $this->property();
        $this->property(); //não pedido

        $response = $this->getJson("/api/map/summaries?ids={$second->id},{$first->id}")->assertOk();

        $this->assertSame([$first->id, $second->id], array_column($response->json('data'), 'id'));
        $response->assertJsonPath('data.0.title', $first->title)
            ->assertJsonPath('data.0.bedrooms', 3)
            ->assertJsonPath('data.0.neighborhood', 'Bela Vista');
        $this->assertEquals(90, $response->json('data.0.area'));
    }

    public function test_summaries_ignore_inactive_ads(): void
    {
        $paused = $this->property([], ['status' => AdvertisementStatus::PAUSED]);

        $this->getJson("/api/map/summaries?ids={$paused->id}")->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_summaries_validate_the_ids(): void
    {
        $this->getJson('/api/map/summaries')->assertStatus(422);
        $this->getJson('/api/map/summaries?ids=1,abc')->assertStatus(422);
        $this->getJson('/api/map/summaries?ids='.implode(',', range(1, 51)))->assertStatus(422);
    }

    // --- carga de teste --------------------------------------------------------

    public function test_the_load_seeder_creates_the_fake_ads_and_the_command_removes_them(): void
    {
        $real = $this->property();

        $this->seed(MapaCargaSeeder::class);

        $owner = User::where('email', MapaCargaSeeder::OWNER_EMAIL)->sole();
        $fake = Advertisement::where('created_by', $owner->id)->count();
        $this->assertGreaterThanOrEqual(5000, $fake);
        $this->assertSame($fake, Property::whereIn('advertisement_id', Advertisement::where('created_by', $owner->id)->select('id'))->count());
        $this->assertTrue(Advertisement::where('created_by', $owner->id)->get()->every(
            fn ($ad) => str_starts_with($ad->title, MapaCargaSeeder::TITLE_PREFIX)
        ));

        $this->artisan('mapa:apagar-carga')->assertExitCode(0);

        $this->assertSame(1, Advertisement::count());
        $this->assertSame($real->id, Advertisement::sole()->id);
        $this->assertSame(1, Property::count());
        $this->assertDatabaseMissing('users', ['email' => MapaCargaSeeder::OWNER_EMAIL]);
    }

    public function test_the_load_seeder_and_the_cleanup_refuse_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        //direto, sem o db:seed: em produção ele pede confirmação antes de chegar ao seeder
        (new MapaCargaSeeder())->run();
        $this->assertDatabaseCount('advertisements', 0);

        $this->artisan('mapa:apagar-carga')->assertExitCode(1);
    }
}
