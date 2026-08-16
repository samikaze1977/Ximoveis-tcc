<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    /** UserFactory hashes 'password' for every user it builds. */
    private const PASSWORD = 'password';

    private function makeAdmin(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);

        $admin = new Admin();
        $admin->user_id = $user->id;
        $admin->granted_by = null;
        $admin->save();

        return $user;
    }

    public function test_login_with_email_returns_a_bearer_token(): void
    {
        $user = User::factory()->create(['email' => 'joe@example.com']);

        $this->postJson('/api/users/login', [
            'email' => 'joe@example.com',
            'password' => self::PASSWORD,
        ])
            ->assertStatus(200)
            ->assertJson(['message' => 'Usuário logado com sucesso', 'token_type' => 'Bearer'])
            ->assertJsonStructure(['message', 'access_token', 'token_type']);
    }

    public function test_login_with_cpf_returns_a_bearer_token(): void
    {
        User::factory()->create(['cpf' => '12345678901']);

        $this->postJson('/api/users/login', [
            'cpf' => '12345678901',
            'password' => self::PASSWORD,
        ])
            ->assertStatus(200)
            ->assertJsonStructure(['access_token']);
    }

    public function test_login_rejects_a_wrong_password(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $this->postJson('/api/users/login', [
            'email' => 'joe@example.com',
            'password' => 'senha-errada',
        ])
            ->assertStatus(400)
            ->assertJson(['message' => 'Credenciais Inválidas']);
    }

    public function test_login_rejects_an_unknown_email(): void
    {
        $this->postJson('/api/users/login', [
            'email' => 'ninguem@example.com',
            'password' => self::PASSWORD,
        ])
            ->assertStatus(400)
            ->assertJson(['message' => 'Credenciais Inválidas']);
    }

    public function test_login_requires_an_email_or_a_cpf(): void
    {
        $this->postJson('/api/users/login', ['password' => self::PASSWORD])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'cpf']);
    }

    /**
     * A user with an admins row must receive a token named 'admin_token' that
     * also carries the matching ability — UserService::isAdmin() reads the name
     * while the 'ability' middleware reads the ability, so both have to be set.
     */
    public function test_login_grants_the_admin_token_and_ability_to_an_admin(): void
    {
        $user = $this->makeAdmin(['email' => 'adm@example.com']);

        $plain = $this->postJson('/api/users/login', [
            'email' => 'adm@example.com',
            'password' => self::PASSWORD,
        ])->assertStatus(200)->json('access_token');

        $token = PersonalAccessToken::findToken($plain);

        $this->assertSame('admin_token', $token->name);
        $this->assertSame(['admin_token'], $token->abilities);
        $this->assertSame($user->id, $token->tokenable_id);
    }

    public function test_login_grants_only_the_auth_token_ability_to_a_plain_user(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $plain = $this->postJson('/api/users/login', [
            'email' => 'joe@example.com',
            'password' => self::PASSWORD,
        ])->json('access_token');

        $token = PersonalAccessToken::findToken($plain);

        $this->assertSame('auth_token', $token->name);
        $this->assertSame(['auth_token'], $token->abilities);
    }

    public function test_a_token_from_login_opens_the_admin_routes(): void
    {
        $this->makeAdmin(['email' => 'adm@example.com']);

        $token = $this->postJson('/api/users/login', [
            'email' => 'adm@example.com',
            'password' => self::PASSWORD,
        ])->json('access_token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admins')
            ->assertStatus(200);
    }

    public function test_a_plain_token_from_login_is_refused_by_the_admin_routes(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $token = $this->postJson('/api/users/login', [
            'email' => 'joe@example.com',
            'password' => self::PASSWORD,
        ])->json('access_token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admins')
            ->assertStatus(403);
    }

    public function test_logout_deletes_the_current_token(): void
    {
        $user = User::factory()->create();
        $plain = $user->createToken('auth_token', ['auth_token'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$plain)
            ->postJson('/api/users/logout')
            ->assertStatus(200)
            ->assertJson(['message' => 'Logout realizado com sucesso']);

        $this->assertNull(PersonalAccessToken::findToken($plain));
    }

    /** An admin token must clear the logout ability check too. */
    public function test_logout_works_for_an_admin_token(): void
    {
        $user = $this->makeAdmin();
        $plain = $user->createToken('admin_token', ['admin_token'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$plain)
            ->postJson('/api/users/logout')
            ->assertStatus(200);

        $this->assertNull(PersonalAccessToken::findToken($plain));
    }

    public function test_logout_requires_authentication(): void
    {
        $this->postJson('/api/users/logout')->assertStatus(401);
    }
}
