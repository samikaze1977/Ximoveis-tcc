<?php

namespace Tests\Feature;

use App\Enum\LocationPrecision;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Property;
use App\Services\GeocodingService;
use App\Services\LocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Geocodificação pelo Nominatim: da busca mais precisa para a mais ampla, sem
 * nunca impedir a publicação e respeitando a política de uso (1 requisição por
 * segundo, User-Agent com e-mail de contato).
 */
class GeocodingServiceTest extends TestCase
{
    use RefreshDatabase;

    private const NOMINATIM = 'nominatim.openstreetmap.org/*';

    /** MASP, na Avenida Paulista, 1578. */
    private const MASP = [['lat' => '-23.5613', 'lon' => '-46.6560']];

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.nominatim.email', 'grupo@homelink.test');
        Sleep::fake();
    }

    private function property(array $attributes = [], array $city = []): Property
    {
        $city = City::factory()->create(array_merge(['name' => 'São Paulo', 'state' => 'São Paulo', 'acronym' => 'SP'], $city));
        $advertisement = Advertisement::factory()->create(['city_id' => $city->id]);

        return Property::factory()->create(array_merge([
            'advertisement_id' => $advertisement->id,
            'address' => 'Avenida Paulista, 1578',
            'postal_code' => '01310-200',
        ], $attributes));
    }

    public function test_the_full_address_is_stored_with_address_precision(): void
    {
        Http::fake([self::NOMINATIM => Http::response(self::MASP)]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $property->refresh();
        $this->assertSame(-23.5613, (float) $property->latitude);
        $this->assertSame(-46.656, (float) $property->longitude);
        $this->assertSame(LocationPrecision::ENDERECO, $property->location_precision);
        $this->assertNotNull($property->geocoded_at);
        Http::assertSentCount(1);
    }

    public function test_the_request_follows_the_usage_policy(): void
    {
        Http::fake([self::NOMINATIM => Http::response(self::MASP)]);
        //a coluna state é texto livre do admin; vale o nome que vem da sigla
        $property = $this->property(city: ['state' => 'SP']);

        GeocodingService::geocodeProperty($property);

        Http::assertSent(fn (Request $request) => $request->hasHeader('User-Agent', 'HomeLink-TCC/1.0 (grupo@homelink.test)')
            && $request['email'] === 'grupo@homelink.test'
            && $request['countrycodes'] === 'br'
            && $request['street'] === 'Avenida Paulista, 1578'
            && $request['city'] === 'São Paulo'
            && $request['state'] === 'São Paulo'
            && $request['postalcode'] === '01310-200');
    }

    public function test_it_falls_back_to_the_postal_code(): void
    {
        Http::fake([self::NOMINATIM => Http::sequence()->push([])->push([])->push(self::MASP)]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $this->assertSame(LocationPrecision::CEP, $property->refresh()->location_precision);
        Http::assertSentCount(3);

        //2ª: a rua sem o número; 3ª: só o CEP
        [$second, $third] = [Http::recorded()[1][0], Http::recorded()[2][0]];
        $this->assertSame('Avenida Paulista', $second['street']);
        $this->assertArrayNotHasKey('postalcode', $second->data());
        $this->assertSame('01310-200', $third['postalcode']);
        $this->assertArrayNotHasKey('street', $third->data());
    }

    public function test_the_city_is_the_last_resort_and_is_logged(): void
    {
        Log::spy();
        Http::fake([self::NOMINATIM => Http::sequence()->push([])->push([])->push([])->push(self::MASP)]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $this->assertSame(LocationPrecision::CIDADE, $property->refresh()->location_precision);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'precisão: cidade'));
    }

    public function test_an_address_without_number_is_stored_as_street(): void
    {
        Http::fake([self::NOMINATIM => Http::response(self::MASP)]);
        $property = $this->property(['address' => 'Rua 7 de Setembro']);

        GeocodingService::geocodeProperty($property);

        $this->assertSame(LocationPrecision::RUA, $property->refresh()->location_precision);
    }

    public function test_an_address_without_number_retries_the_street_without_postal_code(): void
    {
        Http::fake([self::NOMINATIM => Http::sequence()->push([])->push(self::MASP)]);
        $property = $this->property(['address' => 'Rua 7 de Setembro']);

        GeocodingService::geocodeProperty($property);

        $this->assertSame(LocationPrecision::RUA, $property->refresh()->location_precision);
        $second = Http::recorded()[1][0];
        $this->assertSame('Rua 7 de Setembro', $second['street']);
        $this->assertArrayNotHasKey('postalcode', $second->data());
    }

    public function test_nothing_found_leaves_no_coordinates_and_logs(): void
    {
        Log::spy();
        Http::fake([self::NOMINATIM => Http::response([])]);
        //um endereço antigo com coordenadas não pode ficar com elas
        $property = $this->property(['latitude' => -23.5, 'longitude' => -46.6, 'location_precision' => LocationPrecision::ENDERECO]);

        GeocodingService::geocodeProperty($property);

        $property->refresh();
        $this->assertNull($property->latitude);
        $this->assertNull($property->longitude);
        $this->assertNull($property->location_precision);
        Http::assertSentCount(4);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'nenhum resultado'));
    }

    // --- coordenadas devolvidas pelo Nominatim ---------------------------------

    /** @return array<string, array{0: mixed, 1: mixed}> */
    public static function invalidCoordinates(): array
    {
        return [
            'texto não numérico' => ['abc', '-46.6'],
            'vazio' => ['', ''],
            'ausente' => [null, null],
            'infinito' => ['1e999', '-46.6'],
            'latitude fora do globo' => ['95', '-46.6'],
            'longitude fora do globo' => ['-23.5', '200'],
            'ponto nulo no oceano' => ['0', '0'],
            'ordem trocada (latitude -46)' => ['-46.6', '-23.5'],
            'fora do Brasil (Lisboa)' => ['38.72', '-9.14'],
            'fora do Brasil (Buenos Aires)' => ['-34.6', '-58.4'],
        ];
    }

    #[DataProvider('invalidCoordinates')]
    public function test_invalid_coordinates_are_never_stored(mixed $latitude, mixed $longitude): void
    {
        Log::spy();
        Http::fake([self::NOMINATIM => Http::response([['lat' => $latitude, 'lon' => $longitude]])]);
        $property = $this->property(['latitude' => -23.5, 'longitude' => -46.6, 'location_precision' => LocationPrecision::ENDERECO]);

        GeocodingService::geocodeProperty($property);

        $property->refresh();
        $this->assertNull($property->latitude);
        $this->assertNull($property->longitude);
        $this->assertNull($property->location_precision);
        //sem ponto bom, tenta as buscas mais amplas até o fim
        Http::assertSentCount(4);
    }

    public function test_an_invalid_result_falls_through_to_the_next_search(): void
    {
        Http::fake([self::NOMINATIM => Http::sequence()
            ->push([['lat' => '0', 'lon' => '0']])
            ->push(self::MASP)]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $property->refresh();
        $this->assertSame(-23.5613, (float) $property->latitude);
        //o primeiro resultado (ponto nulo) foi descartado; vale a segunda busca, só a rua
        $this->assertSame(LocationPrecision::RUA, $property->location_precision);
        Http::assertSentCount(2);
    }

    public function test_valid_coordinates_are_numeric_rounded_to_the_column_precision(): void
    {
        $this->assertSame([-23.5613, -46.656], GeocodingService::validPoint('-23.5613', '-46.6560'));
        $this->assertSame([-23.5613, -46.656], GeocodingService::validPoint(-23.5613, -46.656));
        $this->assertSame([-23.5613457, -46.6559677], GeocodingService::validPoint('-23.56134567890', '-46.65596770001'));
        //os extremos continentais do Brasil são aceitos
        $this->assertNotNull(GeocodingService::validPoint('5.27', '-60.0'));
        $this->assertNotNull(GeocodingService::validPoint('-33.75', '-53.4'));
        $this->assertNotNull(GeocodingService::validPoint('-9.0', '-73.99'));
    }

    public function test_an_unreachable_nominatim_stops_at_the_first_attempt(): void
    {
        Log::spy();
        $calls = 0;
        Http::fake(function (Request $request) use (&$calls) {
            $calls++;

            return Http::failedConnection()($request);
        });
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        $this->assertSame(1, $calls);
        $this->assertNull($property->refresh()->latitude);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'falhou'));
    }

    public function test_an_error_status_is_a_failure_too(): void
    {
        Log::spy();
        Http::fake([self::NOMINATIM => Http::response('', 503)]);
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        Http::assertSentCount(1);
        $this->assertNull($property->refresh()->latitude);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'HTTP 503'));
    }

    public function test_a_busy_lock_is_logged_and_sends_nothing(): void
    {
        Log::spy();
        Http::fake();
        config()->set('services.nominatim.lock_wait', 0);
        Cache::lock('nominatim', 10)->get(); //outra requisição em andamento
        $property = $this->property();

        GeocodingService::geocodeProperty($property);

        Http::assertNothingSent();
        $this->assertNull($property->refresh()->latitude);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'falhou'));
    }

    public function test_requests_are_spaced_by_one_second(): void
    {
        Http::fake([self::NOMINATIM => Http::sequence()->push([])->push(self::MASP)]);

        GeocodingService::geocodeProperty($this->property());

        //a 1ª sai na hora; a 2ª espera o que falta para completar 1 segundo
        Sleep::assertSleptTimes(1);
        Sleep::assertSlept(fn ($duration) => $duration->totalMicroseconds > 0 && $duration->totalMicroseconds <= 1_000_000);
    }

    public function test_without_a_contact_email_nothing_is_sent(): void
    {
        Log::spy();
        Http::fake();
        config()->set('services.nominatim.email', null);

        GeocodingService::geocodeProperty($this->property());

        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'NOMINATIM_EMAIL'));
    }

    public static function addresses(): array
    {
        //[endereço antigo, rua, número, complemento]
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
        Http::fake([self::NOMINATIM => Http::response(self::MASP)]);
        $property = $this->property(['address' => 'Avenida Paulista, 1578 - apto 42']);

        GeocodingService::geocodeProperty($property);

        Http::assertSent(fn (Request $request) => $request['street'] === 'Avenida Paulista, 1578');
    }

    // --- comando imoveis:geocodificar ----------------------------------------

    public function test_the_command_fills_only_what_is_missing_and_can_run_again(): void
    {
        Http::fake([self::NOMINATIM => Http::response(self::MASP)]);
        $this->property(['latitude' => -22.9, 'longitude' => -43.2, 'location_precision' => LocationPrecision::ENDERECO]);
        $missing = [$this->property(), $this->property()];

        $this->artisan('imoveis:geocodificar')->assertExitCode(0);

        Http::assertSentCount(2);
        foreach ($missing as $property) {
            $this->assertSame(LocationPrecision::ENDERECO, $property->refresh()->location_precision);
        }

        //segunda rodada: todos já têm coordenadas, nada sai para a rede
        $this->artisan('imoveis:geocodificar')->assertExitCode(0);
        Http::assertSentCount(2);
    }

    // --- migração: conferência da ordem do par -------------------------------

    public function test_the_migration_puts_latitude_first_and_drops_points_outside_brazil(): void
    {
        $migration = require database_path('migrations/2026_10_08_000000_add_geolocation_to_properties_table.php');

        $this->assertSame([-23.55, -46.63], $migration::latLngFrom('[-23.55,-46.63]'));
        $this->assertSame([-23.55, -46.63], $migration::latLngFrom('[-46.63,-23.55]')); //invertido
        $this->assertNull($migration::latLngFrom('[48.85,2.35]'));                      //Paris
        $this->assertNull($migration::latLngFrom('não é json'));
    }
}
