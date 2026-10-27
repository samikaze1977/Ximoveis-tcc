<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\BusinessType;
use App\Enum\LocationPrecision;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Media;
use App\Models\Property;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Página pública de detalhe do anúncio, aberta pelo "Ver detalhes" das
 * vitrines. É uma rota aberta, então o que ela deixa de devolver importa tanto
 * quanto o que devolve.
 */
class AdvertisementDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->city = City::factory()->create();
        $this->owner = User::factory()->create([
            'phone_number' => '11987654321',
            'email' => 'dono@exemplo.test',
        ]);
    }

    private function property(): Advertisement
    {
        $advertisement = Advertisement::factory()->create([
            'created_by' => $this->owner->id,
            'city_id' => $this->city->id,
        ]);

        Property::factory()->create([
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::SALE,
            'amenities' => ['Pool', 'Gym'],
        ]);

        return $advertisement;
    }

    public function test_the_detail_is_public(): void
    {
        $advertisement = $this->property();

        $this->getJson("/api/advertisements/{$advertisement->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.kind', 'property')
            ->assertJsonPath('data.business_type', BusinessType::SALE->value);
    }

    public function test_it_answers_404_for_an_advertisement_that_does_not_exist(): void
    {
        $this->getJson('/api/advertisements/999999')->assertStatus(404);
    }

    public function test_it_returns_every_photo_not_just_the_cover(): void
    {
        $advertisement = $this->property();

        foreach ([1, 2, 3] as $order) {
            Media::factory()->create([
                'advertisement_id' => $advertisement->id,
                'order' => $order,
            ]);
        }

        $this->getJson("/api/advertisements/{$advertisement->id}")
            ->assertStatus(200)
            ->assertJsonCount(3, 'data.images');
    }

    public function test_it_includes_the_amenities_and_the_technical_sheet(): void
    {
        $advertisement = $this->property();

        $this->getJson("/api/advertisements/{$advertisement->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.amenities', ['Pool', 'Gym'])
            ->assertJsonStructure(['data' => ['bedrooms', 'bathrooms', 'parking', 'area', 'neighborhood']]);
    }

    /**
     * A rota é aberta: publicar telefone e e-mail aqui seria entregá-los a
     * qualquer coletor automático.
     */
    public function test_it_hides_the_owner_contact_from_anonymous_visitors(): void
    {
        $advertisement = $this->property();

        $response = $this->getJson("/api/advertisements/{$advertisement->id}");
        $owner = $response->assertStatus(200)->json('data.owner');

        $this->assertSame($this->owner->name, $owner['name']);
        $this->assertFalse($owner['contact_visible']);
        $this->assertArrayNotHasKey('phone', $owner);
        $this->assertArrayNotHasKey('email', $owner);
    }

    public function test_it_shows_the_owner_contact_to_an_authenticated_visitor(): void
    {
        $advertisement = $this->property();
        $visitor = User::factory()->create();

        $this->withHeader(
            'Authorization',
            'Bearer '.$visitor->createToken('auth_token', ['auth_token'])->plainTextToken
        );

        $owner = $this->getJson("/api/advertisements/{$advertisement->id}")
            ->assertStatus(200)
            ->json('data.owner');

        $this->assertTrue($owner['contact_visible']);
        $this->assertSame('dono@exemplo.test', $owner['email']);
        $this->assertSame('11987654321', $owner['phone']);
    }

    /** O endereço exato e o CEP só existem na forma do dono. */
    public function test_it_never_exposes_the_exact_address(): void
    {
        $advertisement = $this->property();
        $advertisement->property->update(['address' => 'Rua Secreta, 42', 'postal_code' => '01234-567']);

        $data = $this->getJson("/api/advertisements/{$advertisement->id}")->json('data');

        $this->assertArrayNotHasKey('address', $data);
        $this->assertArrayNotHasKey('postal_code', $data);
        //nem mesmo para o próprio dono nesta rota: para editar existe /edit
        $this->assertStringNotContainsString('Rua Secreta', json_encode($data));
    }

    /**
     * O texto do endereço continua fora, mas o ponto no mapa vai para todos:
     * Street View e mapa precisam funcionar para quem não tem conta.
     */
    public function test_visitors_and_users_receive_the_coordinates(): void
    {
        $advertisement = $this->property();
        $advertisement->property->update([
            'latitude' => -23.5613,
            'longitude' => -46.656,
            'location_precision' => LocationPrecision::ENDERECO,
        ]);

        $this->getJson("/api/advertisements/{$advertisement->id}")
            ->assertJsonPath('data.latitude', -23.5613)
            ->assertJsonPath('data.longitude', -46.656)
            ->assertJsonPath('data.location_precision', 'endereco');

        $this->getJson("/api/advertisements/{$advertisement->id}", $this->bearer(User::factory()->create()))
            ->assertJsonPath('data.latitude', -23.5613)
            ->assertJsonPath('data.longitude', -46.656)
            ->assertJsonPath('data.location_precision', 'endereco');
    }

    public function test_a_property_without_coordinates_answers_null(): void
    {
        $advertisement = $this->property();

        $data = $this->getJson("/api/advertisements/{$advertisement->id}")->json('data');

        foreach (['latitude', 'longitude', 'location_precision'] as $field) {
            $this->assertArrayHasKey($field, $data);
            $this->assertNull($data[$field]);
        }
    }

    public function test_a_service_detail_brings_category_and_price_unit(): void
    {
        $advertisement = Advertisement::factory()->service()->create([
            'created_by' => $this->owner->id,
            'city_id' => $this->city->id,
        ]);

        Service::factory()->create([
            'advertisement_id' => $advertisement->id,
            'category' => 'Jardinagem',
            'price_type_custom' => 'por diária',
        ]);

        $this->getJson("/api/advertisements/{$advertisement->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.kind', 'service')
            ->assertJsonPath('data.category', 'Jardinagem')
            ->assertJsonPath('data.price_unit', 'por diária');
    }

    // --- anúncio fora do ar ---------------------------------------------------

    private function paused(): Advertisement
    {
        $advertisement = $this->property();
        $advertisement->status = AdvertisementStatus::PAUSED;
        $advertisement->save();

        return $advertisement;
    }

    private function bearer(User $user, string $token = 'auth_token'): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken($token, [$token])->plainTextToken];
    }

    /**
     * A vitrine já escondia o anúncio pausado, mas a URL direta seguia
     * respondendo. 404, e não 403, para não confirmar que ele existe.
     */
    public function test_a_paused_advertisement_is_hidden_from_visitors(): void
    {
        $this->getJson('/api/advertisements/'.$this->paused()->id)->assertStatus(404);
    }

    public function test_a_paused_advertisement_is_hidden_from_other_accounts(): void
    {
        $advertisement = $this->paused();
        $stranger = User::factory()->create();

        $this->getJson('/api/advertisements/'.$advertisement->id, $this->bearer($stranger))
            ->assertStatus(404);
    }

    /** O dono chega a ele pelo "Ver detalhes" de "Meus anúncios". */
    public function test_the_owner_still_sees_a_paused_advertisement(): void
    {
        $advertisement = $this->paused();

        $this->getJson('/api/advertisements/'.$advertisement->id, $this->bearer($this->owner))
            ->assertStatus(200)
            ->assertJsonPath('data.id', $advertisement->id);
    }

    public function test_an_admin_still_sees_a_paused_advertisement(): void
    {
        $advertisement = $this->paused();
        $admin = User::factory()->create();

        $this->getJson('/api/advertisements/'.$advertisement->id, $this->bearer($admin, 'admin_token'))
            ->assertStatus(200);
    }
}
