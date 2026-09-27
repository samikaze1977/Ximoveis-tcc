<?php

namespace Tests\Feature;

use App\Http\Requests\AdvertisementStoreRequest;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Serviço com cobrança "Fazer orçamento": sem valor fixo, gravado com preço
 * nulo — e não zero, que o faria parecer grátis e cair no filtro "Até R$ 100".
 *
 * E serviço não tem visualização 3D: o formulário não oferece mais o campo, e
 * a API recusa o arquivo.
 */
class ServiceQuoteTest extends TestCase
{
    use RefreshDatabase;

    private const QUOTE = AdvertisementStoreRequest::SERVICE_QUOTE;

    private User $owner;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->city = City::factory()->create();
        $this->owner = User::factory()->create();

        $this->withHeader(
            'Authorization',
            'Bearer '.$this->owner->createToken('auth_token', ['auth_token'])->plainTextToken
        );
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'ad_type' => 'service',
            'title' => 'Reforma de banheiro',
            'city_id' => $this->city->id,
            'category' => 'Reformas',
            'price_unit' => self::QUOTE,
        ], $overrides);
    }

    private function serviceOfOwner(array $service = []): Advertisement
    {
        $advertisement = Advertisement::factory()->service()->create([
            'created_by' => $this->owner->id,
            'city_id' => $this->city->id,
        ]);

        Service::factory()->create(array_merge(['advertisement_id' => $advertisement->id], $service));

        return $advertisement;
    }

    // --- criação ---------------------------------------------------------------

    public function test_a_quote_service_needs_no_price(): void
    {
        $this->postJson('/api/advertisements', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('advertisement.price', null)
            ->assertJsonPath('advertisement.price_unit', self::QUOTE);

        $this->assertDatabaseHas('services', ['price' => null, 'price_type_custom' => self::QUOTE]);
    }

    /** O formulário guarda o último preço digitado; ele não pode ir para a vitrine. */
    public function test_a_price_sent_with_a_quote_is_discarded(): void
    {
        $this->postJson('/api/advertisements', $this->payload(['price' => 350]))->assertStatus(201);

        $this->assertNull(Service::firstOrFail()->price);
    }

    public function test_a_priced_service_still_requires_a_price(): void
    {
        $this->postJson('/api/advertisements', $this->payload(['price_unit' => 'por hora']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('price');
    }

    public function test_a_property_still_requires_a_price(): void
    {
        $this->postJson('/api/advertisements', [
            'ad_type' => 'sale',
            'title' => 'Casa',
            'city_id' => $this->city->id,
            'property_type' => 'House',
            'ambient_type' => 'Whole',
            'rooms' => 2,
            'bathrooms' => 1,
            'parking' => 1,
            'neighborhood' => 'Centro',
            //um imóvel não tem cobrança; mandar a de orçamento não dispensa o preço
            'price_unit' => self::QUOTE,
        ])->assertStatus(422)->assertJsonValidationErrors('price');
    }

    // --- vitrine -------------------------------------------------------------

    public function test_the_listing_and_the_detail_show_a_quote_without_price(): void
    {
        $advertisement = $this->serviceOfOwner(['price' => null, 'price_type_custom' => self::QUOTE]);

        $this->getJson('/api/advertisements?type=Service')
            ->assertStatus(200)
            ->assertJsonPath('data.0.price', null)
            ->assertJsonPath('data.0.price_unit', self::QUOTE);

        $this->getJson('/api/advertisements/'.$advertisement->id)
            ->assertStatus(200)
            ->assertJsonPath('data.price', null);
    }

    /** Sem valor, o orçamento não pertence a nenhuma faixa de preço. */
    public function test_a_price_range_does_not_match_a_quote(): void
    {
        $this->serviceOfOwner(['price' => null, 'price_type_custom' => self::QUOTE]);
        $priced = $this->serviceOfOwner(['price' => 80, 'price_type_custom' => 'por hora']);

        $this->getJson('/api/advertisements?type=Service&max_price=100')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $priced->id);
    }

    // --- edição --------------------------------------------------------------

    public function test_switching_to_quote_clears_the_price(): void
    {
        $advertisement = $this->serviceOfOwner(['price' => 90, 'price_type_custom' => 'por hora']);

        $this->putJson('/api/advertisements/'.$advertisement->id, ['price_unit' => self::QUOTE, 'price' => ''])
            ->assertStatus(200)
            ->assertJsonPath('advertisement.price', null);
    }

    public function test_switching_to_quote_discards_a_leftover_price(): void
    {
        $advertisement = $this->serviceOfOwner(['price' => 90, 'price_type_custom' => 'por hora']);

        $this->putJson('/api/advertisements/'.$advertisement->id, ['price_unit' => self::QUOTE, 'price' => 90])
            ->assertStatus(200);

        $this->assertNull($advertisement->service()->firstOrFail()->price);
    }

    /** O preço gravado está vazio: sair do orçamento exige informar um. */
    public function test_leaving_quote_requires_a_price(): void
    {
        $advertisement = $this->serviceOfOwner(['price' => null, 'price_type_custom' => self::QUOTE]);

        $this->putJson('/api/advertisements/'.$advertisement->id, ['price_unit' => 'por hora'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('price');

        $this->putJson('/api/advertisements/'.$advertisement->id, ['price_unit' => 'por hora', 'price' => 120])
            ->assertStatus(200);
    }

    /** Editar outro campo de um orçamento não pede preço. */
    public function test_a_quote_service_can_be_edited_without_a_price(): void
    {
        $advertisement = $this->serviceOfOwner(['price' => null, 'price_type_custom' => self::QUOTE]);

        $this->putJson('/api/advertisements/'.$advertisement->id, ['title' => 'Reforma completa', 'price' => ''])
            ->assertStatus(200);

        $this->assertSame('Reforma completa', $advertisement->fresh()->title);
    }

    // --- sem modelo 3D -------------------------------------------------------

    public function test_a_service_cannot_carry_a_3d_model_at_creation(): void
    {
        $this->post('/api/advertisements', $this->payload([
            'model_3d' => UploadedFile::fake()->create('casa.glb', 200),
        ]), ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('model_3d');

        $this->assertDatabaseCount('advertisements', 0);
    }

    public function test_a_service_cannot_receive_a_3d_model_in_edit(): void
    {
        $advertisement = $this->serviceOfOwner();

        $this->post('/api/advertisements/'.$advertisement->id, [
            '_method' => 'PUT',
            'model_3d' => UploadedFile::fake()->create('casa.glb', 200),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('model_3d');
    }
}
