<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Tela de perfil: editar os dados da conta, trocar a foto e ler o resumo.
 *
 * A fronteira entre contas vale para tudo aqui — o perfil de uma conta não pode
 * ser lido nem editado por outra — e a foto tem uma regra própria: o caminho do
 * arquivo é escrito pelo servidor, nunca aceito como texto do cliente.
 */
class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->user = User::factory()->create();
    }

    private function authenticate(User $user): void
    {
        $this->withHeader(
            'Authorization',
            'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken
        );
    }

    /**
     * fake()->image() depende da extensão GD, ausente neste ambiente; para a
     * validação 'image' basta o MIME declarado, que é o que o Laravel lê.
     */
    private function imageFile(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'image/jpeg');
    }

    private function advertisementsFor(User $user, int $properties, int $services): void
    {
        $city = City::factory()->create();

        Advertisement::factory()->count($properties)->create([
            'created_by' => $user->id,
            'city_id' => $city->id,
        ]);

        Advertisement::factory()->service()->count($services)->create([
            'created_by' => $user->id,
            'city_id' => $city->id,
        ]);
    }

    // --- resumo da conta -----------------------------------------------------

    public function test_the_summary_requires_authentication(): void
    {
        $this->getJson('/api/users/'.$this->user->id.'/summary')->assertStatus(401);
    }

    public function test_the_summary_counts_properties_services_and_favorites(): void
    {
        $this->advertisementsFor($this->user, properties: 3, services: 2);

        $saved = Advertisement::factory()->create(['city_id' => City::factory()]);
        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $saved->id]);

        $this->authenticate($this->user);

        $this->getJson('/api/users/'.$this->user->id.'/summary')
            ->assertStatus(200)
            ->assertJson(['properties' => 3, 'services' => 2, 'favorites' => 1]);
    }

    /**
     * O número do resumo e a lista de "Meus anúncios" contam a mesma história:
     * lá o dono vê o que está pausado, aqui ele também é contado.
     */
    public function test_a_paused_advertisement_is_still_counted(): void
    {
        Advertisement::factory()->withStatus(AdvertisementStatus::PAUSED)->create([
            'created_by' => $this->user->id,
            'city_id' => City::factory(),
        ]);

        $this->authenticate($this->user);

        $this->getJson('/api/users/'.$this->user->id.'/summary')
            ->assertStatus(200)
            ->assertJsonPath('properties', 1);
    }

    public function test_the_summary_of_another_account_is_forbidden(): void
    {
        $other = User::factory()->create();
        $this->advertisementsFor($other, properties: 4, services: 0);

        $this->authenticate($this->user);

        $this->getJson('/api/users/'.$other->id.'/summary')->assertStatus(403);
    }

    public function test_an_empty_account_reports_zeros(): void
    {
        $this->authenticate($this->user);

        $this->getJson('/api/users/'.$this->user->id.'/summary')
            ->assertStatus(200)
            ->assertJson(['properties' => 0, 'services' => 0, 'favorites' => 0]);
    }

    // --- edição dos dados ----------------------------------------------------

    public function test_it_updates_the_name_and_returns_the_saved_user(): void
    {
        $this->authenticate($this->user);

        $this->putJson('/api/users/'.$this->user->id, ['name' => 'Maria Silva'])
            ->assertStatus(200)
            ->assertJsonPath('user.name', 'Maria Silva');

        $this->assertSame('Maria Silva', $this->user->fresh()->name);
    }

    public function test_the_saved_user_never_carries_the_password(): void
    {
        $this->authenticate($this->user);

        $this->putJson('/api/users/'.$this->user->id, ['name' => 'Maria Silva'])
            ->assertStatus(200)
            ->assertJsonMissingPath('user.password');
    }

    // --- foto de perfil ------------------------------------------------------

    public function test_it_stores_the_avatar_and_points_the_account_at_it(): void
    {
        $this->authenticate($this->user);

        $response = $this->post('/api/users/'.$this->user->id, [
            '_method' => 'PUT',
            'avatar' => $this->imageFile('eu.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $url = $response->json('user.avatar_url');

        $this->assertStringStartsWith('/storage/avatars/', $url);
        Storage::disk('public')->assertExists(substr($url, strlen('/storage/')));
    }

    /**
     * Só o último arquivo é alcançável pela conta; deixar o anterior no disco
     * seria acumular imagem órfã a cada troca de foto.
     */
    public function test_replacing_the_avatar_deletes_the_previous_file(): void
    {
        $this->authenticate($this->user);

        $first = $this->post('/api/users/'.$this->user->id, [
            '_method' => 'PUT',
            'avatar' => $this->imageFile('antiga.jpg'),
        ], ['Accept' => 'application/json'])->json('user.avatar_url');

        $second = $this->post('/api/users/'.$this->user->id, [
            '_method' => 'PUT',
            'avatar' => $this->imageFile('nova.jpg'),
        ], ['Accept' => 'application/json'])->json('user.avatar_url');

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing(substr($first, strlen('/storage/')));
        Storage::disk('public')->assertExists(substr($second, strlen('/storage/')));
    }

    public function test_it_removes_the_avatar_and_its_file(): void
    {
        $this->authenticate($this->user);

        $url = $this->post('/api/users/'.$this->user->id, [
            '_method' => 'PUT',
            'avatar' => $this->imageFile('eu.jpg'),
        ], ['Accept' => 'application/json'])->json('user.avatar_url');

        $this->post('/api/users/'.$this->user->id, [
            '_method' => 'PUT',
            'remove_avatar' => '1',
        ], ['Accept' => 'application/json'])->assertStatus(200)->assertJsonPath('user.avatar_url', null);

        Storage::disk('public')->assertMissing(substr($url, strlen('/storage/')));
    }

    public function test_it_refuses_a_file_that_is_not_an_image(): void
    {
        $this->authenticate($this->user);

        $this->post('/api/users/'.$this->user->id, [
            '_method' => 'PUT',
            'avatar' => UploadedFile::fake()->create('curriculo.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('avatar');

        $this->assertNull($this->user->fresh()->avatar_url);
    }

    /**
     * O caminho da foto é escrito pelo servidor depois de guardar o arquivo.
     * Aceitá-lo como texto deixaria a foto do perfil apontar para qualquer
     * endereço — inclusive um fora da aplicação.
     */
    public function test_the_avatar_path_cannot_be_set_as_plain_text(): void
    {
        $this->authenticate($this->user);

        $this->putJson('/api/users/'.$this->user->id, [
            'avatar_url' => 'https://exemplo.invalido/foto.jpg',
        ])->assertStatus(200);

        $this->assertNull($this->user->fresh()->avatar_url);
    }

    public function test_the_profile_of_another_account_cannot_be_edited(): void
    {
        $other = User::factory()->create();
        $this->authenticate($this->user);

        $this->putJson('/api/users/'.$other->id, ['name' => 'Invadido'])->assertStatus(403);

        $this->assertNotSame('Invadido', $other->fresh()->name);
    }

    /**
     * A lista de favoritos só mostra o que está no ar; o número do resumo
     * segue a mesma regra, senão os dois divergiriam.
     */
    public function test_the_favorites_count_follows_the_favorites_list(): void
    {
        $city = City::factory()->create();
        $active = Advertisement::factory()->create(['city_id' => $city->id]);
        $paused = Advertisement::factory()->withStatus(AdvertisementStatus::PAUSED)->create(['city_id' => $city->id]);

        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $active->id]);
        Favorite::create(['user_id' => $this->user->id, 'advertisement_id' => $paused->id]);

        $this->authenticate($this->user);

        $this->getJson('/api/users/'.$this->user->id.'/summary')
            ->assertStatus(200)
            ->assertJsonPath('favorites', 1);
    }
}
