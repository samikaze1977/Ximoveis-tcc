<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Property;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Filtros e busca por texto da vitrine — o que a tela inicial e as abas
 * Comprar, Alugar e Serviços enviam para a API.
 *
 * O ponto sensível é o preço, que mora em duas tabelas (properties e services):
 * um filtro que só soubesse de uma delas esvaziaria a aba da outra.
 */
class AdvertisementFilterTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->city = City::factory()->create(['name' => 'São Paulo', 'acronym' => 'SP']);
    }

    private function property(array $advertisement = [], array $property = []): Advertisement
    {
        $ad = Advertisement::factory()->create(array_merge([
            'city_id' => $this->city->id,
        ], $advertisement));

        Property::factory()->create(array_merge([
            'advertisement_id' => $ad->id,
            'business_type' => BusinessType::SALE,
        ], $property));

        return $ad->fresh();
    }

    private function service(array $advertisement = [], array $service = []): Advertisement
    {
        $ad = Advertisement::factory()->service()->create(array_merge([
            'city_id' => $this->city->id,
        ], $advertisement));

        Service::factory()->create(array_merge(['advertisement_id' => $ad->id], $service));

        return $ad->fresh();
    }

    private function ids(string $url): array
    {
        return collect($this->getJson($url)->assertStatus(200)->json('data'))
            ->pluck('id')
            ->sort()
            ->values()
            ->all();
    }

    // --- busca por texto -----------------------------------------------------

    public function test_it_finds_by_title(): void
    {
        $wanted = $this->property(['title' => 'Cobertura com vista']);
        $this->property(['title' => 'Kitnet compacta']);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?q=cobertura'));
    }

    public function test_the_search_ignores_letter_case(): void
    {
        $wanted = $this->property(['title' => 'Cobertura com vista']);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?q=COBERTURA'));
    }

    public function test_it_finds_by_neighborhood(): void
    {
        $wanted = $this->property([], ['neighborhood' => 'Pinheiros']);
        $this->property([], ['neighborhood' => 'Butantã']);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?q=pinheiros'));
    }

    public function test_it_finds_by_city(): void
    {
        $other = City::factory()->create(['name' => 'Campinas', 'acronym' => 'SP']);

        $wanted = $this->property();
        $this->property(['city_id' => $other->id]);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?q='.urlencode('São Paulo')));
    }

    public function test_it_finds_by_address(): void
    {
        $wanted = $this->property([], ['address' => 'Rua Harmonia, 123']);
        $this->property([], ['address' => 'Avenida Paulista, 900']);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?q=harmonia'));
    }

    /**
     * Cada palavra pode estar num campo diferente: "casa" no título e
     * "Pinheiros" no bairro precisam encontrar o mesmo anúncio.
     */
    public function test_every_word_has_to_appear_somewhere(): void
    {
        $wanted = $this->property(['title' => 'Casa reformada'], ['neighborhood' => 'Pinheiros']);
        $this->property(['title' => 'Casa reformada'], ['neighborhood' => 'Butantã']);
        $this->property(['title' => 'Apartamento novo'], ['neighborhood' => 'Pinheiros']);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?q=casa+pinheiros'));
    }

    /**
     * '%' e '_' são curingas do LIKE. Digitados na caixa de busca eles são
     * ruído, não padrão: sem removê-los, "a%b" viraria "qualquer coisa com um
     * 'a' seguido de um 'b' em algum ponto" e devolveria quase a vitrine toda.
     */
    public function test_a_wildcard_is_typing_noise_and_not_a_pattern(): void
    {
        //descrição e endereço são fixados porque o termo tem duas letras: o
        //texto aleatório da factory casaria com 'ab' por acidente
        $quiet = ['description' => 'Sem ruido'];
        $noAddress = ['neighborhood' => 'Pinheiros', 'address' => 'Rua Um, 1'];

        //'Casa bonita' tem um 'a' e, mais adiante, um 'b' — casaria com %a%b%
        $this->property(['title' => 'Casa bonita'] + $quiet, $noAddress);
        $wanted = $this->property(['title' => 'Kitnet ab compacta'] + $quiet, $noAddress);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?q=a%25b'));
    }

    /** Sobrando só curingas, não sobra texto: é o mesmo que não buscar nada. */
    public function test_a_search_made_only_of_wildcards_is_an_empty_search(): void
    {
        $this->property();
        $this->property();

        $this->getJson('/api/advertisements?q=%25')->assertStatus(200)->assertJsonCount(2, 'data');
    }

    public function test_an_empty_search_returns_the_whole_listing(): void
    {
        $this->property();
        $this->property();

        $this->getJson('/api/advertisements?q=')->assertStatus(200)->assertJsonCount(2, 'data');
        $this->getJson('/api/advertisements?q=+')->assertStatus(200)->assertJsonCount(2, 'data');
    }

    public function test_the_search_does_not_reach_a_paused_advertisement(): void
    {
        $this->property([
            'title' => 'Cobertura com vista',
            'status' => AdvertisementStatus::PAUSED,
        ]);

        $this->assertSame([], $this->ids('/api/advertisements?q=cobertura'));
    }

    // --- tipo de imóvel e quartos -------------------------------------------

    public function test_it_filters_by_property_type(): void
    {
        $wanted = $this->property([], ['property_type' => PropertyType::HOUSE]);
        $this->property([], ['property_type' => PropertyType::APARTMENT]);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?property_type=House'));
    }

    /** "3 quartos" é um piso: quem procura três aceita quatro. */
    public function test_the_rooms_filter_is_a_minimum(): void
    {
        $three = $this->property([], ['rooms' => 3]);
        $four = $this->property([], ['rooms' => 4]);
        $this->property([], ['rooms' => 2]);

        $this->assertSame([$three->id, $four->id], $this->ids('/api/advertisements?rooms=3'));
    }

    // --- faixa de preço ------------------------------------------------------

    public function test_it_filters_properties_by_price_range(): void
    {
        $wanted = $this->property([], ['price' => 450000]);
        $this->property([], ['price' => 120000]);
        $this->property([], ['price' => 900000]);

        $url = '/api/advertisements?min_price=300000&max_price=600000';

        $this->assertSame([$wanted->id], $this->ids($url));
    }

    /**
     * O preço do serviço está em outra tabela; um filtro que só olhasse
     * properties esvaziaria a aba de serviços.
     */
    public function test_it_filters_services_by_price_range(): void
    {
        $wanted = $this->service([], ['price' => 180]);
        $this->service([], ['price' => 900]);

        $url = '/api/advertisements?type=Service&min_price=100&max_price=300';

        $this->assertSame([$wanted->id], $this->ids($url));
    }

    public function test_a_minimum_price_alone_is_enough(): void
    {
        $wanted = $this->property([], ['price' => 900000]);
        $this->property([], ['price' => 120000]);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?min_price=500000'));
    }

    public function test_a_maximum_price_alone_is_enough(): void
    {
        $wanted = $this->property([], ['price' => 120000]);
        $this->property([], ['price' => 900000]);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?max_price=500000'));
    }

    public function test_it_refuses_a_maximum_below_the_minimum(): void
    {
        $this->getJson('/api/advertisements?min_price=500&max_price=100')
            ->assertStatus(422)
            ->assertJsonValidationErrors('max_price');
    }

    // --- categoria de serviço ------------------------------------------------

    public function test_it_filters_services_by_category(): void
    {
        $wanted = $this->service([], ['category' => 'Limpeza']);
        $this->service([], ['category' => 'Mudanças']);

        $this->assertSame([$wanted->id], $this->ids('/api/advertisements?category=Limpeza'));
    }

    // --- combinações ---------------------------------------------------------

    /**
     * A aba Comprar já manda type e business_type; os filtros da tela entram
     * por cima, e todos têm de valer ao mesmo tempo.
     */
    public function test_the_filters_narrow_each_other(): void
    {
        $wanted = $this->property(
            ['title' => 'Casa ampla'],
            ['business_type' => BusinessType::SALE, 'property_type' => PropertyType::HOUSE, 'rooms' => 3, 'price' => 400000]
        );

        //cada um destes erra em exatamente um critério
        $this->property(['title' => 'Casa ampla'], ['business_type' => BusinessType::RENT, 'property_type' => PropertyType::HOUSE, 'rooms' => 3, 'price' => 400000]);
        $this->property(['title' => 'Casa ampla'], ['business_type' => BusinessType::SALE, 'property_type' => PropertyType::APARTMENT, 'rooms' => 3, 'price' => 400000]);
        $this->property(['title' => 'Casa ampla'], ['business_type' => BusinessType::SALE, 'property_type' => PropertyType::HOUSE, 'rooms' => 1, 'price' => 400000]);
        $this->property(['title' => 'Casa ampla'], ['business_type' => BusinessType::SALE, 'property_type' => PropertyType::HOUSE, 'rooms' => 3, 'price' => 2000000]);
        $this->property(['title' => 'Galpão'], ['business_type' => BusinessType::SALE, 'property_type' => PropertyType::HOUSE, 'rooms' => 3, 'price' => 400000]);

        $url = '/api/advertisements?type=Property&business_type=Sale&q=casa&property_type=House&rooms=3&min_price=300000&max_price=600000';

        $this->assertSame([$wanted->id], $this->ids($url));
    }

    public function test_the_filters_survive_into_the_pagination_links(): void
    {
        $this->property(['title' => 'Cobertura com vista']);

        $response = $this->getJson('/api/advertisements?q=cobertura&per_page=1')->assertStatus(200);

        $this->assertStringContainsString('q=cobertura', $response->json('links.first'));
    }

    public function test_an_unknown_property_type_is_refused(): void
    {
        $this->getJson('/api/advertisements?property_type=Castelo')
            ->assertStatus(422)
            ->assertJsonValidationErrors('property_type');
    }
}
