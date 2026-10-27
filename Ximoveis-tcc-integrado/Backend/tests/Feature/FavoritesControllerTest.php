<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\BusinessType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Favorite;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Favoritos: salvar um anúncio na conta, listar o que foi salvo e desfazer.
 *
 * A fronteira testada aqui é a mesma dos anúncios — nenhum verbo pode alcançar
 * a lista de outra conta — com um agravante: o dono do favorito nunca vem do
 * corpo da requisição, só do token.
 */
class FavoritesControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->city = City::factory()->create();
        $this->user = User::factory()->create();
    }

    private function authenticate(User $user): void
    {
        $this->withHeader(
            'Authorization',
            'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken
        );
    }

    private function advertisement(array $attributes = []): Advertisement
    {
        $ad = Advertisement::factory()->create(array_merge([
            'created_by' => User::factory(),
            'city_id' => $this->city->id,
        ], $attributes));

        Property::factory()->create([
            'advertisement_id' => $ad->id,
            'business_type' => BusinessType::SALE,
        ]);

        return $ad->fresh();
    }

    // --- só usuário autenticado favorita ------------------------------------

    public function test_guests_cannot_list_favorites(): void
    {
        $this->getJson('/api/favorites')->assertStatus(401);
    }

    public function test_guests_cannot_favorite_an_advertisement(): void
    {
        $advertisement = $this->advertisement();

        $this->postJson('/api/favorites', ['advertisement_id' => $advertisement->id])
            ->assertStatus(401);

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_guests_cannot_remove_a_favorite(): void
    {
        $advertisement = $this->advertisement();
        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $advertisement->id]);

        $this->deleteJson('/api/favorites/'.$advertisement->id)->assertStatus(401);

        $this->assertDatabaseCount('favorites', 1);
    }

    // --- salvar --------------------------------------------------------------

    public function test_it_links_the_favorite_to_the_authenticated_account(): void
    {
        $advertisement = $this->advertisement();
        $this->authenticate($this->user);

        $this->postJson('/api/favorites', ['advertisement_id' => $advertisement->id])
            ->assertStatus(201)
            ->assertJsonPath('favorited', true);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $this->user->id,
            'advertisement_id' => $advertisement->id,
        ]);
    }

    /**
     * O dono do favorito sai do token, não do corpo: aceitar um user_id enviado
     * pelo cliente deixaria qualquer conta encher a lista de outra.
     */
    public function test_it_ignores_a_user_id_sent_by_the_client(): void
    {
        $advertisement = $this->advertisement();
        $victim = User::factory()->create();
        $this->authenticate($this->user);

        $this->postJson('/api/favorites', [
            'advertisement_id' => $advertisement->id,
            'user_id' => $victim->id,
        ])->assertStatus(201);

        $this->assertDatabaseMissing('favorites', ['user_id' => $victim->id]);
        $this->assertDatabaseHas('favorites', ['user_id' => $this->user->id]);
    }

    public function test_favoriting_twice_does_not_duplicate_the_row(): void
    {
        $advertisement = $this->advertisement();
        $this->authenticate($this->user);

        $this->postJson('/api/favorites', ['advertisement_id' => $advertisement->id])->assertStatus(201);
        $this->postJson('/api/favorites', ['advertisement_id' => $advertisement->id])->assertStatus(201);

        $this->assertDatabaseCount('favorites', 1);
    }

    public function test_it_refuses_an_advertisement_that_does_not_exist(): void
    {
        $this->authenticate($this->user);

        $this->postJson('/api/favorites', ['advertisement_id' => 999])
            ->assertStatus(422)
            ->assertJsonValidationErrors('advertisement_id');
    }

    // --- listar --------------------------------------------------------------

    public function test_it_lists_only_the_favorites_of_the_account(): void
    {
        $mine = $this->advertisement();
        $theirs = $this->advertisement();
        $other = User::factory()->create();

        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $mine->id]);
        Favorite::create(['user_id' => $other->id, 'advertisement_id' => $theirs->id]);

        $this->authenticate($this->user);

        $this->getJson('/api/favorites')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.is_favorited', true);
    }

    /**
     * Pausado, o anúncio está fora do ar — a página de detalhe responde 404 —,
     * e um card na lista levaria a esse "não encontrado". O favorito não é
     * apagado: reativado o anúncio, ele volta à lista.
     */
    public function test_a_paused_advertisement_leaves_the_list_until_it_is_reactivated(): void
    {
        $advertisement = $this->advertisement(['status' => AdvertisementStatus::PAUSED]);
        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $advertisement->id]);

        $this->authenticate($this->user);

        $this->getJson('/api/favorites')->assertStatus(200)->assertJsonCount(0, 'data');
        $this->assertDatabaseCount('favorites', 1);

        $advertisement->status = AdvertisementStatus::ACTIVE;
        $advertisement->save();

        $this->getJson('/api/favorites')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $advertisement->id);
    }

    public function test_a_paused_advertisement_cannot_be_favorited(): void
    {
        $advertisement = $this->advertisement(['status' => AdvertisementStatus::PAUSED]);
        $this->authenticate($this->user);

        $this->postJson('/api/favorites', ['advertisement_id' => $advertisement->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('advertisement_id');

        $this->assertDatabaseCount('favorites', 0);
    }

    // --- remover -------------------------------------------------------------

    public function test_it_removes_the_favorite_of_the_account(): void
    {
        $advertisement = $this->advertisement();
        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $advertisement->id]);

        $this->authenticate($this->user);

        $this->deleteJson('/api/favorites/'.$advertisement->id)
            ->assertStatus(200)
            ->assertJsonPath('favorited', false);

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_removing_does_not_touch_the_favorite_of_another_account(): void
    {
        $advertisement = $this->advertisement();
        $other = User::factory()->create();
        Favorite::create(['user_id' => $other->id, 'advertisement_id' => $advertisement->id]);

        $this->authenticate($this->user);

        $this->deleteJson('/api/favorites/'.$advertisement->id)->assertStatus(200);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $other->id,
            'advertisement_id' => $advertisement->id,
        ]);
    }

    // --- o coração nas vitrines ---------------------------------------------

    public function test_the_listing_reports_the_favorite_state_of_the_account(): void
    {
        $favorited = $this->advertisement();
        $this->advertisement();

        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $favorited->id]);

        $this->authenticate($this->user);

        $response = $this->getJson('/api/advertisements')->assertStatus(200);

        $states = collect($response->json('data'))->pluck('is_favorited', 'id');

        $this->assertTrue($states[$favorited->id]);
        $this->assertSame(1, $states->filter()->count());
    }

    public function test_the_listing_reports_no_favorite_for_a_guest(): void
    {
        $advertisement = $this->advertisement();
        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $advertisement->id]);

        $this->getJson('/api/advertisements')
            ->assertStatus(200)
            ->assertJsonPath('data.0.is_favorited', false);
    }

    public function test_the_detail_reports_the_favorite_state_of_the_account(): void
    {
        $advertisement = $this->advertisement();
        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $advertisement->id]);

        $this->authenticate($this->user);

        $this->getJson('/api/advertisements/'.$advertisement->id)
            ->assertStatus(200)
            ->assertJsonPath('data.is_favorited', true);
    }

    /**
     * O favorito é um vínculo com o anúncio, e não uma cópia dele: apagado o
     * anúncio, a linha sobraria apontando para o vazio.
     */
    public function test_deleting_the_advertisement_removes_the_favorite(): void
    {
        $advertisement = $this->advertisement();
        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $advertisement->id]);

        $advertisement->delete();

        $this->assertDatabaseCount('favorites', 0);
    }
}
