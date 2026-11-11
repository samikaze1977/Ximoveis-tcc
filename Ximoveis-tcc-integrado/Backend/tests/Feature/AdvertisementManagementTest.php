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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Página "Meus anúncios": listar os da conta, abrir para editar, salvar e
 * excluir. O ponto sensível aqui é a fronteira entre contas — nenhum destes
 * verbos pode alcançar o anúncio de outra pessoa.
 */
class AdvertisementManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->city = City::factory()->create();
        $this->owner = User::factory()->create();
    }

    private function authenticate(User $user): void
    {
        $this->withHeader(
            'Authorization',
            'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken
        );
    }

    private function propertyOf(User $user, array $advertisement = []): Advertisement
    {
        $ad = Advertisement::factory()->create(array_merge([
            'created_by' => $user->id,
            'city_id' => $this->city->id,
        ], $advertisement));

        Property::factory()->create([
            'advertisement_id' => $ad->id,
            'business_type' => BusinessType::SALE,
        ]);

        return $ad->fresh();
    }

    private function serviceOf(User $user): Advertisement
    {
        $ad = Advertisement::factory()->service()->create([
            'created_by' => $user->id,
            'city_id' => $this->city->id,
        ]);

        Service::factory()->create(['advertisement_id' => $ad->id]);

        return $ad->fresh();
    }

    // --- listagem da conta ---------------------------------------------------

    public function test_my_advertisements_require_authentication(): void
    {
        $this->getJson('/api/advertisements/mine')->assertStatus(401);
    }

    public function test_it_lists_only_my_advertisements(): void
    {
        $this->propertyOf($this->owner);
        $this->propertyOf(User::factory()->create());

        $this->authenticate($this->owner);

        $this->getJson('/api/advertisements/mine')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_the_listing_includes_advertisements_that_are_not_published(): void
    {
        //o dono precisa enxergar o que a vitrine esconde para poder reativar
        $this->propertyOf($this->owner, ['status' => AdvertisementStatus::PAUSED]);

        $this->authenticate($this->owner);

        $this->getJson('/api/advertisements/mine')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', AdvertisementStatus::PAUSED->value);
    }

    // --- detalhe para edição -------------------------------------------------

    public function test_the_owner_sees_the_fields_needed_to_edit(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        $this->getJson("/api/advertisements/{$advertisement->id}/edit")
            ->assertStatus(200)
            ->assertJsonPath('data.ad_type', 'sale')
            ->assertJsonStructure(['data' => ['postal_code', 'address', 'status', 'amenities', 'medias']]);
    }

    public function test_someone_else_cannot_open_my_edit_form(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate(User::factory()->create());

        //recusa explícita: o cliente não precisa deduzir a permissão pelo
        //formato da resposta
        $this->getJson("/api/advertisements/{$advertisement->id}/edit")->assertStatus(403);
    }

    public function test_the_edit_form_requires_authentication(): void
    {
        $advertisement = $this->propertyOf($this->owner);

        $this->getJson("/api/advertisements/{$advertisement->id}/edit")->assertStatus(401);
    }

    // --- edição --------------------------------------------------------------

    public function test_the_owner_updates_the_advertisement(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'title' => 'Título corrigido',
            'neighborhood' => 'Jardins',
            'price' => 990000,
        ])->assertStatus(200)->assertJsonPath('advertisement.title', 'Título corrigido');

        $this->assertDatabaseHas('advertisements', ['id' => $advertisement->id, 'title' => 'Título corrigido']);
        $this->assertDatabaseHas('properties', ['advertisement_id' => $advertisement->id, 'neighborhood' => 'Jardins']);
    }

    /**
     * A negação da checagem de dono estava invertida e a coluna consultada não
     * existia: o dono levava 403 e o anúncio era ineditável.
     */
    public function test_the_owner_is_not_refused_by_the_ownership_check(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$advertisement->id}", ['title' => 'Editado pelo dono'])
            ->assertStatus(200);
    }

    public function test_someone_else_cannot_update_my_advertisement(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate(User::factory()->create());

        $this->putJson("/api/advertisements/{$advertisement->id}", ['title' => 'Invasão'])
            ->assertStatus(403);

        $this->assertDatabaseMissing('advertisements', ['title' => 'Invasão']);
    }

    public function test_a_property_can_switch_between_sale_and_rent(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$advertisement->id}", ['ad_type' => 'rent'])
            ->assertStatus(200);

        $this->assertDatabaseHas('properties', [
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::RENT->value,
        ]);
    }

    public function test_an_advertisement_cannot_change_its_nature(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        //virar serviço exigiria apagar o detalhe e recriar noutra tabela
        $this->putJson("/api/advertisements/{$advertisement->id}", ['ad_type' => 'service'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('ad_type');
    }

    public function test_a_required_field_cannot_be_blanked_out(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$advertisement->id}", ['title' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_fields_that_are_not_sent_are_left_alone(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $originalNeighborhood = $advertisement->property->neighborhood;
        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$advertisement->id}", ['title' => 'Só o título'])
            ->assertStatus(200);

        $this->assertDatabaseHas('properties', [
            'advertisement_id' => $advertisement->id,
            'neighborhood' => $originalNeighborhood,
        ]);
    }

    public function test_a_service_updates_its_own_fields(): void
    {
        $advertisement = $this->serviceOf($this->owner);
        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'category' => 'Jardinagem',
            'price' => 240,
            'price_unit' => 'por diária',
        ])->assertStatus(200);

        $this->assertDatabaseHas('services', [
            'advertisement_id' => $advertisement->id,
            'category' => 'Jardinagem',
            'price_type_custom' => 'por diária',
        ]);
    }

    public function test_the_owner_pauses_the_advertisement(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'status' => AdvertisementStatus::PAUSED->value,
        ])->assertStatus(200);

        //status é $guarded: só chega ao banco por atribuição explícita
        $this->assertSame(AdvertisementStatus::PAUSED, $advertisement->fresh()->status);
    }

    /**
     * O formulário de edição envia o estado inteiro, inclusive o que ficou em
     * branco. String vazia vira null antes da validação, e é assim que o dono
     * consegue apagar um campo opcional que preencheu por engano.
     */
    public function test_an_optional_field_can_be_cleared(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $advertisement->property->update(['construction_year' => 1990, 'address' => 'Rua A, 1 - fundos']);
        $this->authenticate($this->owner);

        $this->post("/api/advertisements/{$advertisement->id}", [
            '_method' => 'PUT',
            'construction_year' => '',
            'complement' => '',
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $property = $advertisement->property->fresh();
        $this->assertNull($property->construction_year);
        $this->assertNull($property->complement);
        $this->assertSame('Rua A, 1', $property->address);
    }

    public function test_the_area_cannot_be_cleared(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        $this->post("/api/advertisements/{$advertisement->id}", [
            '_method' => 'PUT',
            'area' => '',
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('area');
    }

    public function test_the_amenities_list_can_be_emptied(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $advertisement->property->update(['amenities' => ['Pool', 'Gym']]);
        $this->authenticate($this->owner);

        //multipart não expressa array vazio: o campo escalar em branco é a forma
        //de dizer "nenhuma"
        $this->post("/api/advertisements/{$advertisement->id}", [
            '_method' => 'PUT',
            'amenities' => '',
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $this->assertEmpty($advertisement->property->fresh()->amenities ?? []);
    }

    // --- fotos ---------------------------------------------------------------

    public function test_the_owner_adds_photos(): void
    {
        Storage::fake('public');
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        $this->post("/api/advertisements/{$advertisement->id}", [
            '_method' => 'PUT',
            'images' => [
                UploadedFile::fake()->create('a.jpg', 50, 'image/jpeg'),
                UploadedFile::fake()->create('b.jpg', 50, 'image/jpeg'),
            ],
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $this->assertSame(2, $advertisement->medias()->count());
        //a ordem cresce para a foto nova não competir com a capa existente
        $this->assertSame([1, 2], $advertisement->medias()->pluck('order')->all());
    }

    public function test_the_owner_removes_a_photo_and_its_file(): void
    {
        Storage::fake('public');
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate($this->owner);

        Storage::disk('public')->put('advertisements/capa.png', 'conteudo');
        $media = Media::factory()->create([
            'advertisement_id' => $advertisement->id,
            'url' => '/storage/advertisements/capa.png',
        ]);

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'remove_media_ids' => [$media->id],
        ])->assertStatus(200);

        $this->assertDatabaseMissing('medias', ['id' => $media->id]);
        //sem isso cada exclusão deixaria um arquivo órfão no disco
        Storage::disk('public')->assertMissing('advertisements/capa.png');
    }

    public function test_removing_cannot_reach_a_photo_of_another_advertisement(): void
    {
        $mine = $this->propertyOf($this->owner);
        $theirs = $this->propertyOf(User::factory()->create());
        $media = Media::factory()->create(['advertisement_id' => $theirs->id]);

        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$mine->id}", ['remove_media_ids' => [$media->id]])
            ->assertStatus(200);

        $this->assertDatabaseHas('medias', ['id' => $media->id]);
    }

    // --- exclusão ------------------------------------------------------------

    public function test_the_owner_deletes_the_advertisement_with_its_details(): void
    {
        Storage::fake('public');
        $advertisement = $this->propertyOf($this->owner);
        Storage::disk('public')->put('advertisements/capa.png', 'conteudo');
        Media::factory()->create([
            'advertisement_id' => $advertisement->id,
            'url' => '/storage/advertisements/capa.png',
        ]);

        $this->authenticate($this->owner);

        $this->deleteJson("/api/advertisements/{$advertisement->id}")->assertStatus(200);

        $this->assertDatabaseMissing('advertisements', ['id' => $advertisement->id]);
        $this->assertDatabaseMissing('properties', ['advertisement_id' => $advertisement->id]);
        $this->assertDatabaseMissing('medias', ['advertisement_id' => $advertisement->id]);
        Storage::disk('public')->assertMissing('advertisements/capa.png');
    }

    public function test_someone_else_cannot_delete_my_advertisement(): void
    {
        $advertisement = $this->propertyOf($this->owner);
        $this->authenticate(User::factory()->create());

        $this->deleteJson("/api/advertisements/{$advertisement->id}")->assertStatus(403);

        $this->assertDatabaseHas('advertisements', ['id' => $advertisement->id]);
    }

    public function test_a_deleted_advertisement_leaves_the_public_listing(): void
    {
        $advertisement = $this->propertyOf($this->owner, ['status' => AdvertisementStatus::ACTIVE]);
        $this->authenticate($this->owner);

        $this->deleteJson("/api/advertisements/{$advertisement->id}")->assertStatus(200);

        $this->getJson('/api/advertisements')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    // --- geocodificação na edição ---------------------------------------------

    private function geocodedPropertyOf(User $user): Advertisement
    {
        config()->set('services.here.api_key', 'test-here-key');

        $advertisement = $this->propertyOf($user);
        $advertisement->property->update([
            'address' => 'Rua Antiga, 10',
            'latitude' => -22.9,
            'longitude' => -43.2,
            'location_precision' => LocationPrecision::ENDERECO,
        ]);

        return $advertisement;
    }

    public function test_changing_only_price_or_description_does_not_geocode(): void
    {
        $advertisement = $this->geocodedPropertyOf($this->owner);
        Http::fake();
        $this->authenticate($this->owner);

        //o formulário reenvia o endereço igual: não conta como mudança
        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'price' => 123456,
            'description' => 'Descrição nova',
            'address' => 'Rua Antiga, 10',
        ])->assertStatus(200);

        Http::assertNothingSent();
        $this->assertSame(-22.9, (float) $advertisement->property->fresh()->latitude);
    }

    public function test_changing_the_address_geocodes_again(): void
    {
        $advertisement = $this->geocodedPropertyOf($this->owner);
        Http::fake(['https://geocode.search.hereapi.com/*' => Http::response(['items' => [[
            'resultType' => 'houseNumber',
            'position' => ['lat' => -23.5613, 'lng' => -46.6560],
        ]]])]);
        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'address' => 'Avenida Paulista, 1578',
        ])->assertStatus(200);

        Http::assertSentCount(1);
        $property = $advertisement->property->fresh();
        $this->assertSame(-23.5613, (float) $property->latitude);
        $this->assertSame(-46.656, (float) $property->longitude);
    }

    public function test_changing_the_city_geocodes_again(): void
    {
        $advertisement = $this->geocodedPropertyOf($this->owner);
        Http::fake(['https://geocode.search.hereapi.com/*' => Http::response(['items' => [[
            'resultType' => 'houseNumber',
            'position' => ['lat' => -23.5613, 'lng' => -46.6560],
        ]]])]);
        $this->authenticate($this->owner);

        $this->putJson("/api/advertisements/{$advertisement->id}", [
            'city_id' => City::factory()->create()->id,
        ])->assertStatus(200);

        Http::assertSentCount(1);
    }
}
