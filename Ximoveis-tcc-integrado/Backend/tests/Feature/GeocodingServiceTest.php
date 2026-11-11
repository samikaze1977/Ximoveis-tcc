<?php

namespace Tests\Feature;

use App\Enum\LocationPrecision;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Property;
use App\Services\GeocodingService;
use App\Services\LocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GeocodingServiceTest extends TestCase
{
    use RefreshDatabase;

    private const HERE_GEOCODE = 'https://geocode.search.hereapi.com/v1/geocode*';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.here.api_key', 'test-here-key');
    }

    private function property(array $attributes = [], array $city = []): Property
    {
        $city = City::factory()->create(array_merge([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ], $city));
        $advertisement = Advertisement::factory()->create(['city_id' => $city->id]);

        return Property::factory()->create(array_merge([
            'advertisement_id' => $advertisement->id,
            'address' => 'Avenida Paulista, 1578',
            'postal_code' => '01310-200',
        ], $attributes));
    }

    private static function hereResponse(string $latitude = '-23.5613', string $longitude = '-46.6560', string $type = 'houseNumber'): array
    {
        return ['items' => [[
            'resultType' => $type,
            'position' => ['lat' => $latitude, 'lng' => $longitude],
        ]]];
    }

    public function test_it_stores_here_coordinates_and_sends_a_brazil_scoped_query(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(self::hereResponse())]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $property->refresh();
        $this->assertSame(-23.5613, (float) $property->latitude);
        $this->assertSame(-46.656, (float) $property->longitude);
        $this->assertSame(LocationPrecision::ENDERECO, $property->location_precision);
        $this->assertNotNull($property->geocoded_at);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'geocode.search.hereapi.com')
            && $request['apiKey'] === 'test-here-key'
            && $request['in'] === 'countryCode:BRA'
            && str_contains($request['q'], 'Avenida Paulista, 1578')
            && str_contains($request['q'], 'São Paulo'));
    }

    public function test_it_falls_back_to_the_postal_code_when_the_address_is_not_found(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::sequence()
            ->push(['items' => []])
            ->push(['items' => []])
            ->push(self::hereResponse(type: 'postalCodePoint'))]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $this->assertSame(LocationPrecision::CEP, $property->refresh()->location_precision);
        $this->assertSame('01310-200, São Paulo, São Paulo, Brasil', Http::recorded()[2][0]['q']);
        Http::assertSentCount(3);
    }

    public function test_the_city_is_the_last_resort_and_is_logged_as_low_precision(): void
    {
        Log::spy();
        Http::fake([self::HERE_GEOCODE => Http::sequence()
            ->push(['items' => []])
            ->push(['items' => []])
            ->push(['items' => []])
            ->push(self::hereResponse(type: 'locality'))]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $this->assertSame(LocationPrecision::CIDADE, $property->refresh()->location_precision);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'precisão: cidade'));
    }

    public function test_no_result_clears_old_coordinates_after_all_query_fallbacks(): void
    {
        Log::spy();
        Http::fake([self::HERE_GEOCODE => Http::response(['items' => []])]);
        $property = $this->property([
            'latitude' => -23.5,
            'longitude' => -46.6,
            'location_precision' => LocationPrecision::ENDERECO,
        ]);

        GeocodingService::geocodeProperty($property);

        $this->assertNull($property->refresh()->latitude);
        $this->assertNull($property->longitude);
        $this->assertNull($property->location_precision);
        Http::assertSentCount(4);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'nenhum resultado'));
    }

    /** @return array<string, array{0: mixed, 1: mixed}> */
    public static function invalidCoordinates(): array
    {
        return [
            'texto não numérico' => ['abc', '-46.6'],
            'ausente' => [null, null],
            'infinito' => ['1e999', '-46.6'],
            'latitude fora do globo' => ['95', '-46.6'],
            'longitude fora do globo' => ['-23.5', '200'],
            'ponto nulo no oceano' => ['0', '0'],
            'ordem trocada' => ['-46.6', '-23.5'],
            'fora do Brasil' => ['38.72', '-9.14'],
        ];
    }

    #[DataProvider('invalidCoordinates')]
    public function test_invalid_coordinates_are_never_stored(mixed $latitude, mixed $longitude): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(self::hereResponse((string) $latitude, (string) $longitude))]);
        $property = $this->property([
            'latitude' => -23.5,
            'longitude' => -46.6,
            'location_precision' => LocationPrecision::ENDERECO,
        ]);

        GeocodingService::geocodeProperty($property);

        $property->refresh();
        $this->assertNull($property->latitude);
        $this->assertNull($property->longitude);
        $this->assertNull($property->location_precision);
        Http::assertSentCount(4);
    }

    public function test_an_invalid_result_falls_through_to_the_next_query(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::sequence()
            ->push(self::hereResponse('0', '0'))
            ->push(self::hereResponse(type: 'street'))]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $this->assertSame(-23.5613, (float) $property->refresh()->latitude);
        $this->assertSame(LocationPrecision::RUA, $property->location_precision);
        Http::assertSentCount(2);
    }

    public function test_an_unreachable_here_api_stops_after_the_first_attempt(): void
    {
        Log::spy();
        Http::fake([self::HERE_GEOCODE => Http::failedConnection()]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        Http::assertSentCount(1);
        $this->assertNull($property->refresh()->latitude);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'falhou'));
    }

    public function test_without_a_here_key_no_request_is_sent(): void
    {
        Log::spy();
        Http::fake();
        config()->set('services.here.api_key', null);

        GeocodingService::geocodeProperty($this->property());

        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'HERE_API_KEY'));
    }

    public function test_valid_coordinates_are_numeric_rounded_and_limited_to_brazil(): void
    {
        $this->assertSame([-23.5613, -46.656], GeocodingService::validPoint('-23.5613', '-46.6560'));
        $this->assertSame([-23.5613457, -46.6559677], GeocodingService::validPoint('-23.56134567890', '-46.65596770001'));
        $this->assertNull(GeocodingService::validPoint('0', '0'));
        $this->assertNull(GeocodingService::validPoint('38.72', '-9.14'));
    }

    public static function addresses(): array
    {
        return [
            ['Avenida Paulista, 1578', 'Avenida Paulista', '1578', null],
            ['Rua X 13', 'Rua X', '13', null],
            ['Rua X, nº 13', 'Rua X', '13', null],
            ['Rua X, 13 - apto 2', 'Rua X', '13', 'apto 2'],
            ['Rua 25 de Março, 100', 'Rua 25 de Março', '100', null],
            ['Rua X', 'Rua X', null, null],
            ['Rua 7 de Setembro', 'Rua 7 de Setembro', null, null],
            ['Avenida 9 de Julho, 500', 'Avenida 9 de Julho', '500', null],
            ['Rua 7 de Setembro 120', 'Rua 7 de Setembro', '120', null],
        ];
    }

    #[DataProvider('addresses')]
    public function test_an_old_address_is_split_into_parts(string $address, string $street, ?string $number, ?string $complement): void
    {
        $this->assertSame([$street, $number, $complement], LocationService::splitAddress($address));
    }

    public function test_the_parts_compose_back_into_one_line(): void
    {
        $this->assertSame('Rua X, 13 - apto 2', LocationService::composeAddress('Rua X', '13', 'apto 2'));
        $this->assertSame('Rua X', LocationService::composeAddress('Rua X', null, ''));
        $this->assertNull(LocationService::composeAddress(null, '13', null));
    }

    public function test_the_complement_is_not_sent_to_the_geocoder(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(self::hereResponse())]);
        $property = $this->property(['address' => 'Avenida Paulista, 1578 - apto 42']);

        GeocodingService::geocodeProperty($property);

        Http::assertSent(fn ($request) => ! str_contains($request['q'], 'apto 42'));
    }

    public function test_the_command_fills_only_missing_coordinates_and_can_run_again(): void
    {
        Http::fake([self::HERE_GEOCODE => Http::response(self::hereResponse())]);
        $this->property([
            'latitude' => -22.9,
            'longitude' => -43.2,
            'location_precision' => LocationPrecision::ENDERECO,
        ]);
        $missing = [$this->property(), $this->property()];

        $this->artisan('imoveis:geocodificar')->assertExitCode(0);

        Http::assertSentCount(2);
        foreach ($missing as $property) {
            $this->assertSame(LocationPrecision::ENDERECO, $property->refresh()->location_precision);
        }

        $this->artisan('imoveis:geocodificar')->assertExitCode(0);
        Http::assertSentCount(2);
    }

    public function test_the_migration_puts_latitude_first_and_drops_points_outside_brazil(): void
    {
        $migration = require database_path('migrations/2026_10_08_000000_add_geolocation_to_properties_table.php');

        $this->assertSame([-23.55, -46.63], $migration::latLngFrom('[-23.55,-46.63]'));
        $this->assertSame([-23.55, -46.63], $migration::latLngFrom('[-46.63,-23.55]'));
        $this->assertNull($migration::latLngFrom('[48.85,2.35]'));
        $this->assertNull($migration::latLngFrom('não é json'));
    }
}
