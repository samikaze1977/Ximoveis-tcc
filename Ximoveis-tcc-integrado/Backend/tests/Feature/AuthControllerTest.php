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

    /**
     * The client stores the session from this response alone. Without the user
     * it has no id to call /users/{id} with, so the session has no owner and is
     * discarded right after being written.
     */
    public function test_login_returns_the_authenticated_user(): void
    {
        $user = User::factory()->create(['email' => 'joe@example.com', 'name' => 'Joe']);

        $this->postJson('/api/users/login', [
            'email' => 'joe@example.com',
            'password' => self::PASSWORD,
        ])
            ->assertStatus(200)
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.name', 'Joe')
            ->assertJsonPath('user.email', 'joe@example.com');
    }

    /**
     * O cliente precisa decidir para onde mandar o admin logo após o login, e
     * o token não carrega essa informação: admin e comum chegam os dois em
     * `access_token`, distinguidos só pelo nome guardado no servidor.
     */
    public function test_login_flags_an_admin_in_the_user_payload(): void
    {
        $this->makeAdmin(['email' => 'adm@example.com']);

        $this->postJson('/api/users/login', [
            'email' => 'adm@example.com',
            'password' => self::PASSWORD,
        ])
            ->assertStatus(200)
            ->assertJsonPath('user.is_admin', true);
    }

    public function test_login_flags_a_plain_user_as_not_admin(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $this->postJson('/api/users/login', [
            'email' => 'joe@example.com',
            'password' => self::PASSWORD,
        ])
            ->assertStatus(200)
            ->assertJsonPath('user.is_admin', false);
    }

    /**
     * A sessão é revalidada por esta rota ao recarregar a página: se o is_admin
     * não viesse aqui, o admin perderia a condição a cada refresh.
     */
    public function test_the_user_route_also_reports_the_admin_flag(): void
    {
        $user = $this->makeAdmin();
        $token = $user->createToken('admin_token', ['admin_token'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/users/'.$user->id)
            ->assertStatus(200)
            ->assertJsonPath('is_admin', true);
    }

    /** A coluna auxiliar do withExists não pode vazar para o cliente. */
    public function test_the_internal_exists_column_is_never_serialised(): void
    {
        $user = $this->makeAdmin(['email' => 'adm@example.com']);
        $token = $user->createToken('admin_token', ['admin_token'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/users')
            ->assertStatus(200);

        $this->assertArrayNotHasKey('admin_exists', $response->json('data.0'));
    }

    public function test_login_never_returns_the_password_hash(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $response = $this->postJson('/api/users/login', [
            'email' => 'joe@example.com',
            'password' => self::PASSWORD,
        ])->assertStatus(200);

        $this->assertArrayNotHasKey('password', $response->json('user'));
        $this->assertArrayNotHasKey('remember_token', $response->json('user'));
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

    /**
     * Contas antigas guardam o CPF que a API externa aceitou, mesmo que os dígitos
     * verificadores não fechem: o login não pode recalcular e trancá-las para fora.
     */
    public function test_login_with_cpf_does_not_check_the_check_digits_of_existing_accounts(): void
    {
        User::factory()->create(['cpf' => '12345678901']);

        $this->postJson('/api/users/login', ['cpf' => '12345678901', 'password' => self::PASSWORD])
            ->assertStatus(200);
    }

    public function test_login_with_a_formatted_cpf_finds_the_account(): void
    {
        User::factory()->create(['cpf' => '52998224725']);

        $this->postJson('/api/users/login', ['cpf' => '529.982.247-25', 'password' => self::PASSWORD])
            ->assertStatus(200)
            ->assertJsonStructure(['access_token']);
    }

    /** Um CPF sem dígito nenhum ao lado de um e-mail é ignorado: o login segue pelo e-mail. */
    public function test_a_cpf_without_digits_next_to_an_email_does_not_hide_the_email(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $this->postJson('/api/users/login', ['email' => 'joe@example.com', 'cpf' => 'abc', 'password' => self::PASSWORD])
            ->assertStatus(200);
    }

    public function test_an_unknown_account_gets_the_same_400_as_a_wrong_password(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $unknown = $this->postJson('/api/users/login', ['email' => 'ninguem@example.com', 'password' => 'qualquer'])
            ->assertStatus(400);
        $wrong = $this->postJson('/api/users/login', ['email' => 'joe@example.com', 'password' => 'qualquer'])
            ->assertStatus(400);

        $this->assertSame($unknown->json(), $wrong->json());
    }

    public function test_login_refuses_a_cpf_that_is_not_eleven_digits(): void
    {
        $this->postJson('/api/users/login', ['cpf' => '1234', 'password' => self::PASSWORD])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cpf');
    }

    /** O login só pede a senha preenchida: quem já tem conta de 6 caracteres continua entrando. */
    public function test_login_still_accepts_a_short_legacy_password(): void
    {
        User::factory()->create(['email' => 'antigo@example.com', 'password' => bcrypt('123456')]);

        $this->postJson('/api/users/login', ['email' => 'antigo@example.com', 'password' => '123456'])
            ->assertStatus(200);
    }

    // --- limite de tentativas ----------------------------------------------------

    private function failLogin(string $email, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->postJson('/api/users/login', ['email' => $email, 'password' => 'errada'])
                ->assertStatus(400);
        }
    }

    public function test_the_sixth_failed_attempt_on_the_same_account_is_throttled_with_retry_after(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $this->failLogin('joe@example.com', 5);

        //nem a senha certa passa enquanto o limite não vence
        $response = $this->postJson('/api/users/login', ['email' => 'joe@example.com', 'password' => self::PASSWORD])
            ->assertStatus(429)
            ->assertJsonPath('error', 'too_many_login_attempts');

        $this->assertStringContainsString('Muitas tentativas de login', $response->json('message'));
        $this->assertGreaterThan(0, (int) $response->headers->get('Retry-After'));
    }

    public function test_invalid_credentials_keep_answering_400_until_the_limit(): void
    {
        $this->postJson('/api/users/login', ['email' => 'ninguem@example.com', 'password' => 'x'])
            ->assertStatus(400)
            ->assertJson(['message' => 'Credenciais Inválidas']);
    }

    public function test_the_limit_is_per_account_so_another_account_from_the_same_ip_still_logs_in(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);
        User::factory()->create(['email' => 'ana@example.com']);

        $this->failLogin('joe@example.com', 5);

        $this->postJson('/api/users/login', ['email' => 'ana@example.com', 'password' => self::PASSWORD])
            ->assertStatus(200);
    }

    /** Acertar a senha zera o contador: quem erra algumas vezes e acerta não fica no limite. */
    public function test_a_successful_login_clears_the_failed_attempts(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $this->failLogin('joe@example.com', 4);
        $this->postJson('/api/users/login', ['email' => 'joe@example.com', 'password' => self::PASSWORD])
            ->assertStatus(200);

        $this->failLogin('joe@example.com', 4);
    }

    public function test_the_email_is_case_insensitive_for_the_limit(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $this->failLogin('joe@example.com', 3);
        $this->failLogin('JOE@example.com', 2);

        $this->postJson('/api/users/login', ['email' => 'Joe@Example.com', 'password' => self::PASSWORD])
            ->assertStatus(429);
    }

    public function test_one_ip_guessing_many_accounts_is_throttled_as_a_whole(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->failLogin("alvo{$i}@example.com", 1);
        }

        $this->postJson('/api/users/login', ['email' => 'novo@example.com', 'password' => 'x'])
            ->assertStatus(429);
    }

    public function test_the_limit_expires_after_a_minute(): void
    {
        User::factory()->create(['email' => 'joe@example.com']);

        $this->failLogin('joe@example.com', 5);
        $this->postJson('/api/users/login', ['email' => 'joe@example.com', 'password' => self::PASSWORD])
            ->assertStatus(429);

        $this->travel(61)->seconds();

        $this->postJson('/api/users/login', ['email' => 'joe@example.com', 'password' => self::PASSWORD])
            ->assertStatus(200);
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
