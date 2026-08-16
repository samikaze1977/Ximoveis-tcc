<?php

namespace Tests\Feature;

use App\Enum\DocumenStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Mirrors AuthController::login(), which names the token 'admin_token' when
     * the user has an admins row and 'auth_token' otherwise. UserService::isAdmin()
     * reads that name, so the name is what actually grants admin access.
     */
    private function tokenFor(User $user, string $name): string
    {
        return $user->createToken($name, [$name])->plainTextToken;
    }

    private function asUser(User $user, string $tokenName = 'auth_token'): static
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->tokenFor($user, $tokenName));
    }

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/users')->assertStatus(401);
    }

    public function test_index_is_forbidden_for_a_non_admin_token(): void
    {
        $user = User::factory()->create();

        $this->asUser($user)
            ->getJson('/api/users')
            ->assertStatus(403)
            ->assertJson(['message' => 'Acesso negado']);
    }

    public function test_index_returns_paginated_users_for_an_admin_token(): void
    {
        User::factory()->count(3)->create();
        $admin = User::factory()->create();

        $this->asUser($admin, 'admin_token')
            ->getJson('/api/users')
            ->assertStatus(200)
            ->assertJsonStructure(['current_page', 'data', 'per_page', 'total'])
            ->assertJsonPath('total', 4)
            ->assertJsonPath('per_page', 20);
    }

    /**
     * is_admin é derivado da tabela `admins`. Consultado por usuário, a
     * listagem faria uma query por linha; withExists('admin') resolve numa só.
     * O teste trava isso comparando o custo de 3 usuários com o de 12.
     */
    public function test_index_does_not_query_once_per_user_for_the_admin_flag(): void
    {
        $admin = User::factory()->create();

        $countQueries = function (int $extraUsers) use ($admin) {
            User::factory()->count($extraUsers)->create();

            DB::flushQueryLog();
            DB::enableQueryLog();

            $this->withHeader('Authorization', 'Bearer '.$this->tokenFor($admin, 'admin_token'))
                ->getJson('/api/users')
                ->assertStatus(200);

            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $queries;
        };

        //a primeira requisição do teste carrega estado que não se repete
        //(descoberta de pacotes, cache de esquema); só depois dela a contagem
        //reflete o custo real da listagem
        $countQueries(0);

        $withFewUsers = $countQueries(2);
        $withManyUsers = $countQueries(9);

        $this->assertSame(
            $withFewUsers,
            $withManyUsers,
            "A listagem passou de {$withFewUsers} para {$withManyUsers} consultas ao crescer o número de usuários (N+1)."
        );
    }

    public function test_index_never_exposes_password_hashes(): void
    {
        $admin = User::factory()->create();

        $this->asUser($admin, 'admin_token')
            ->getJson('/api/users')
            ->assertStatus(200)
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_show_returns_the_user_to_its_owner(): void
    {
        $user = User::factory()->create();

        $this->asUser($user)
            ->getJson('/api/users/'.$user->id)
            ->assertStatus(200)
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', $user->email);
    }

    public function test_show_is_forbidden_for_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->asUser($user)
            ->getJson('/api/users/'.$other->id)
            ->assertStatus(403)
            ->assertJson(['message' => 'Acesso negado']);
    }

    public function test_show_returns_any_user_to_an_admin_token(): void
    {
        $admin = User::factory()->create();
        $other = User::factory()->create();

        $this->asUser($admin, 'admin_token')
            ->getJson('/api/users/'.$other->id)
            ->assertStatus(200)
            ->assertJsonPath('id', $other->id);
    }

    public function test_update_changes_the_owners_own_data(): void
    {
        $user = User::factory()->create(['name' => 'Nome Antigo']);

        $this->asUser($user)
            ->putJson('/api/users/'.$user->id, ['name' => 'Nome Novo'])
            ->assertStatus(200)
            ->assertJson(['message' => 'Usuário atualizado com sucesso']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nome Novo',
        ]);
    }

    /**
     * phone_number is validated by UserUpdateRequest and cast on the model, so
     * it must survive the mass assignment in update(). Left out of
     * User::$fillable it was silently dropped while the endpoint still
     * answered 200. (cpf is covered separately: it is prohibited on update.)
     */
    public function test_update_persists_phone_number(): void
    {
        $user = User::factory()->create(['phone_number' => '11900000000']);

        $this->asUser($user)
            ->putJson('/api/users/'.$user->id, ['phone_number' => '11955554444'])
            ->assertStatus(200);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'phone_number' => '11955554444',
        ]);
    }

    /**
     * UserStoreRequest accepts a phone_number of up to 20 chars with no lower
     * bound, so a number accepted at registration must remain updatable.
     */
    public function test_update_accepts_a_phone_number_shorter_than_twenty_chars(): void
    {
        $user = User::factory()->create();

        $this->asUser($user)
            ->putJson('/api/users/'.$user->id, ['phone_number' => '11912345678'])
            ->assertStatus(200);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'phone_number' => '11912345678',
        ]);
    }

    /**
     * The realistic client sends the whole profile form back, unchanged fields
     * included. Without Rule::unique()->ignore(), every unique field collides
     * with the user's own row and nothing can ever be updated.
     */
    public function test_update_accepts_the_users_own_unchanged_unique_fields(): void
    {
        $user = User::factory()->create([
            'name' => 'Nome Antigo',
            'email' => 'me@example.com',
            'phone_number' => '11955554444',
            'cpf' => '12345678901',
        ]);

        $this->asUser($user)
            ->putJson('/api/users/'.$user->id, [
                'name' => 'Nome Novo',
                'email' => 'me@example.com',
                'phone_number' => '11955554444',
                'cpf' => '12345678901',
            ])
            ->assertStatus(200)
            ->assertJson(['message' => 'Usuário atualizado com sucesso']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nome Novo',
            'email' => 'me@example.com',
        ]);
    }

    /** The uniqueness check must still bite when the value belongs to someone else. */
    public function test_update_still_rejects_an_email_taken_by_another_user(): void
    {
        $user = User::factory()->create();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->asUser($user)
            ->putJson('/api/users/'.$user->id, ['email' => 'taken@example.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    /**
     * Registration is the only place a CPF is checked against the external
     * document API. Allowing update() to change it would let a cancelled or
     * suspended document in through the side door, still carrying the
     * document_status earned by the previous one.
     */
    public function test_update_rejects_a_cpf_change(): void
    {
        $user = User::factory()->create([
            'cpf' => '11111111111',
            'document_status' => DocumenStatus::REGULAR,
            'document_verified_on' => now(),
        ]);
        $verifiedOn = $user->document_verified_on;

        $this->asUser($user)
            ->putJson('/api/users/'.$user->id, ['cpf' => '99988877766'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cpf')
            ->assertJsonPath('errors.cpf.0', 'A alteração de CPF não é permitida por esta rota');

        $user->refresh();

        $this->assertSame('11111111111', $user->cpf);
        $this->assertSame(DocumenStatus::REGULAR, $user->document_status);
        $this->assertEquals($verifiedOn, $user->document_verified_on);
    }

    /**
     * A client echoing the whole profile form back must not be punished for
     * including the CPF it was given. The value is accepted precisely because
     * it is the one already on record.
     */
    public function test_update_accepts_the_users_own_unchanged_cpf(): void
    {
        $user = User::factory()->create([
            'name' => 'Nome Antigo',
            'cpf' => '11111111111',
        ]);

        $this->asUser($user)
            ->putJson('/api/users/'.$user->id, ['name' => 'Nome Novo', 'cpf' => '11111111111'])
            ->assertStatus(200)
            ->assertJson(['message' => 'Usuário atualizado com sucesso']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nome Novo',
            'cpf' => '11111111111',
        ]);
    }

    /** Someone else's CPF is a change like any other, so it is refused too. */
    public function test_update_rejects_a_cpf_belonging_to_another_user(): void
    {
        $user = User::factory()->create(['cpf' => '11111111111']);
        User::factory()->create(['cpf' => '99988877766']);

        $this->asUser($user)
            ->putJson('/api/users/'.$user->id, ['cpf' => '99988877766'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cpf');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'cpf' => '11111111111']);
    }

    /** An admin gets no exception to the rule either. */
    public function test_an_admin_cannot_change_another_users_cpf(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create(['cpf' => '11111111111']);

        $this->asUser($admin, 'admin_token')
            ->putJson('/api/users/'.$target->id, ['cpf' => '99988877766'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cpf');

        $this->assertDatabaseHas('users', ['id' => $target->id, 'cpf' => '11111111111']);
    }

    /** Registration is untouched: the CPF stays required and validated there. */
    public function test_registration_still_requires_a_cpf(): void
    {
        $this->postJson('/api/users', [
            'name' => 'Fulano',
            'email' => 'fulano@example.com',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
            'phone_number' => '11999998888',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cpf');
    }

    public function test_registration_still_validates_the_cpf_length(): void
    {
        $this->postJson('/api/users', [
            'name' => 'Fulano',
            'email' => 'fulano@example.com',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
            'phone_number' => '11999998888',
            'cpf' => '123',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cpf');
    }

    public function test_update_is_forbidden_for_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create(['name' => 'Intocado']);

        $this->asUser($user)
            ->putJson('/api/users/'.$other->id, ['name' => 'Invadido'])
            ->assertStatus(403)
            ->assertJson(['message' => 'Acesso negado']);

        $this->assertDatabaseHas('users', [
            'id' => $other->id,
            'name' => 'Intocado',
        ]);
    }

    public function test_destroy_removes_the_owners_own_account(): void
    {
        $user = User::factory()->create();

        $this->asUser($user)
            ->deleteJson('/api/users/'.$user->id)
            ->assertStatus(200)
            ->assertJson(['message' => 'Usuário deletado com sucesso']);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_destroy_is_forbidden_for_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->asUser($user)
            ->deleteJson('/api/users/'.$other->id)
            ->assertStatus(403)
            ->assertJson(['message' => 'Acesso negado']);

        $this->assertDatabaseHas('users', ['id' => $other->id]);
    }
}
