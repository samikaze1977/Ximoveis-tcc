<?php

namespace Tests\Feature;

use App\Enum\BusinessType;
use App\Enum\MediaType;
use App\Enum\ReportStatus;
use App\Models\Admin;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Favorite;
use App\Models\Media;
use App\Models\Property;
use App\Models\Report;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Excluir a conta. O delete() direto esbarrava na chave estrangeira dos
 * anúncios e respondia 500 para qualquer conta que já tivesse anunciado; o
 * teste de UserControllerTest só cobria conta vazia, por isso passava.
 */
class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->city = City::factory()->create();
    }

    private function authenticate(User $user, string $token = 'auth_token'): void
    {
        $this->withHeader(
            'Authorization',
            'Bearer '.$user->createToken($token, [$token])->plainTextToken
        );
    }

    /** Anúncio de imóvel com uma foto de verdade no disco. */
    private function propertyWithPhoto(User $user, string $file): Advertisement
    {
        $ad = Advertisement::factory()->create([
            'created_by' => $user->id,
            'city_id' => $this->city->id,
        ]);

        Property::factory()->create(['advertisement_id' => $ad->id, 'business_type' => BusinessType::SALE]);

        Storage::disk('public')->put('advertisements/'.$file, 'foto');
        Media::factory()->create([
            'advertisement_id' => $ad->id,
            'media_type' => MediaType::IMAGE,
            'url' => '/storage/advertisements/'.$file,
        ]);

        return $ad;
    }

    public function test_an_account_with_advertisements_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();

        $property = $this->propertyWithPhoto($user, 'capa.jpg');

        $service = Advertisement::factory()->service()->create([
            'created_by' => $user->id,
            'city_id' => $this->city->id,
        ]);
        Service::factory()->create(['advertisement_id' => $service->id]);

        //o que outras pessoas fizeram sobre os anúncios dela
        Favorite::create(['user_id' => $stranger->id, 'advertisement_id' => $property->id]);
        Report::forceCreate([
            'user_id' => $stranger->id,
            'advertisement_id' => $property->id,
            'reason' => 'spam',
            'details' => 'Anúncio repetido várias vezes.',
            'status' => ReportStatus::Pending,
        ]);

        $this->authenticate($user);

        $this->deleteJson('/api/users/'.$user->id)
            ->assertStatus(200)
            ->assertJson(['message' => 'Usuário deletado com sucesso']);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('advertisements', ['created_by' => $user->id]);
        $this->assertDatabaseCount('properties', 0);
        $this->assertDatabaseCount('services', 0);
        $this->assertDatabaseCount('medias', 0);
        $this->assertDatabaseCount('favorites', 0);
        $this->assertDatabaseCount('reports', 0);
        Storage::disk('public')->assertMissing('advertisements/capa.jpg');
    }

    /** O que a conta fez sobre anúncios alheios também sai com ela. */
    public function test_the_favorites_and_reports_of_the_account_go_with_it(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();
        $theirs = $this->propertyWithPhoto($stranger, 'alheia.jpg');

        Favorite::create(['user_id' => $user->id, 'advertisement_id' => $theirs->id]);
        Report::forceCreate([
            'user_id' => $user->id,
            'advertisement_id' => $theirs->id,
            'reason' => 'fake',
            'details' => 'As fotos são de outro imóvel.',
            'status' => ReportStatus::Pending,
        ]);

        $this->authenticate($user);
        $this->deleteJson('/api/users/'.$user->id)->assertStatus(200);

        $this->assertDatabaseCount('favorites', 0);
        $this->assertDatabaseCount('reports', 0);

        //e o anúncio da outra pessoa fica onde estava, com a foto
        $this->assertDatabaseHas('advertisements', ['id' => $theirs->id]);
        Storage::disk('public')->assertExists('advertisements/alheia.jpg');
    }

    public function test_the_avatar_file_is_removed_with_the_account(): void
    {
        $user = User::factory()->create();

        Storage::disk('public')->put('avatars/eu.jpg', 'foto');
        $user->avatar_url = '/storage/avatars/eu.jpg';
        $user->save();

        $this->authenticate($user);
        $this->deleteJson('/api/users/'.$user->id)->assertStatus(200);

        Storage::disk('public')->assertMissing('avatars/eu.jpg');
    }

    public function test_the_tokens_of_the_account_are_revoked(): void
    {
        $user = User::factory()->create();

        $this->authenticate($user);
        $this->deleteJson('/api/users/'.$user->id)->assertStatus(200);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    }

    /**
     * Uma conta de admin pode sair; quem ela promoveu continua admin — só a
     * referência a quem concedeu fica vazia.
     */
    public function test_an_admin_account_can_be_deleted_without_demoting_who_it_promoted(): void
    {
        $admin = User::factory()->create();
        $promoted = User::factory()->create();

        Admin::forceCreate(['user_id' => $admin->id, 'granted_by' => null]);
        $grant = Admin::forceCreate(['user_id' => $promoted->id, 'granted_by' => $admin->id]);

        $this->authenticate($admin, 'admin_token');
        $this->deleteJson('/api/users/'.$admin->id)->assertStatus(200);

        $this->assertDatabaseMissing('admins', ['user_id' => $admin->id]);
        $this->assertDatabaseHas('admins', [
            'id' => $grant->id,
            'user_id' => $promoted->id,
            'granted_by' => null,
        ]);
    }

    public function test_an_admin_can_delete_an_account_that_has_advertisements(): void
    {
        $admin = User::factory()->create();
        Admin::forceCreate(['user_id' => $admin->id, 'granted_by' => null]);

        $user = User::factory()->create();
        $this->propertyWithPhoto($user, 'capa.jpg');

        $this->authenticate($admin, 'admin_token');
        $this->deleteJson('/api/users/'.$user->id)->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('advertisements', ['created_by' => $user->id]);
    }

    public function test_an_account_cannot_delete_another_one_that_has_advertisements(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $ad = $this->propertyWithPhoto($other, 'capa.jpg');

        $this->authenticate($user);
        $this->deleteJson('/api/users/'.$other->id)->assertStatus(403);

        $this->assertDatabaseHas('advertisements', ['id' => $ad->id]);
        Storage::disk('public')->assertExists('advertisements/capa.jpg');
    }
}
