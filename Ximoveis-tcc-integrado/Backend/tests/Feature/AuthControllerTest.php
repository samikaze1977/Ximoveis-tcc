<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    /** UserFactory hashes 'password' for every user it builds. */
    private const PASSWORD = 'password';
    private const GOOGLE_CLIENT_ID = 'homelink-google-client-id';

    private function googleClaims(array $overrides = []): array
    {
        return array_merge([
            'aud' => self::GOOGLE_CLIENT_ID,
            'iss' => 'https://accounts.google.com',
            'exp' => now()->addHour()->timestamp,
            'sub' => 'google-user-123',
            'email' => 'google@example.com',
            'email_verified' => 'true',
            'name' => 'Google User',
            'given_name' => 'Google',
            'family_name' => 'User',
            'picture' => 'https://lh3.googleusercontent.com/profile.jpg',
            'locale' => 'pt-BR',
        ], $overrides);
    }

    private function fakeGoogleToken(array $claims, int $status = 200): void
    {
        config()->set('services.google_auth.client_id', self::GOOGLE_CLIENT_ID);
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response($claims, $status),
        ]);
    }

    public function test_google_login_creates_a_user_and_returns_a_bearer_token(): void
    {
        $this->fakeGoogleToken($this->googleClaims());

        $response = $this->postJson('/api/users/google', ['id_token' => 'google-id-token'])
            ->assertStatus(200)
            ->assertJson([
                'message' => 'Usuário logado com sucesso',
                'token_type' => 'Bearer',
            ])
            ->assertJsonPath('user.name', 'Google User')
            ->assertJsonPath('user.email', 'google@example.com')
            ->assertJsonPath('user.given_name', 'Google')
            ->assertJsonPath('user.family_name', 'User')
            ->assertJsonPath('user.locale', 'pt-BR')
            ->assertJsonPath('user.avatar_url', 'https://lh3.googleusercontent.com/profile.jpg')
            ->assertJsonPath('user.is_admin', false);

        $user = User::where('email', 'google@example.com')->firstOrFail();
        $this->assertSame('google-user-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->password);
        $this->assertNull($user->phone_number);
        $this->assertNull($user->cpf);

        $token = PersonalAccessToken::findToken($response->json('access_token'));
        $this->assertSame('auth_token', $token->name);
        $this->assertSame(['auth_token'], $token->abilities);
    }

    public function test_google_login_links_a_verified_google_account_to_an_existing_email(): void
    {
        $user = User::factory()->create([
            'email' => 'google@example.com',
            'google_id' => null,
            'avatar_url' => null,
        ]);
        $this->fakeGoogleToken($this->googleClaims());

        $this->postJson('/api/users/google', ['id_token' => 'google-id-token'])
            ->assertStatus(200)
            ->assertJsonPath('user.id', $user->id);

        $this->assertSame('google-user-123', $user->fresh()->google_id);
        $this->assertSame(1, User::where('email', 'google@example.com')->count());
    }

    public function test_google_login_preserves_admin_token_abilities(): void
    {
        $this->makeAdmin(['email' => 'google@example.com']);
        $this->fakeGoogleToken($this->googleClaims());

        $plain = $this->postJson('/api/users/google', ['id_token' => 'google-id-token'])
            ->assertStatus(200)
            ->assertJsonPath('user.is_admin', true)
            ->json('access_token');

        $token = PersonalAccessToken::findToken($plain);
        $this->assertSame('admin_token', $token->name);
        $this->assertSame(['admin_token'], $token->abilities);
    }

    public function test_google_login_rejects_a_token_for_a_different_client(): void
    {
        $this->fakeGoogleToken($this->googleClaims(['aud' => 'another-client']));

        $this->postJson('/api/users/google', ['id_token' => 'google-id-token'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Token do Google inválido']);
    }

    public function test_google_login_rejects_an_unverified_email(): void
    {
        $this->fakeGoogleToken($this->googleClaims(['email_verified' => 'false']));

        $this->postJson('/api/users/google', ['id_token' => 'google-id-token'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Token do Google inválido']);
    }

    public function test_google_login_reports_when_google_cannot_validate_the_token(): void
    {
        $this->fakeGoogleToken(['error' => 'temporarily_unavailable'], 503);

        $this->postJson('/api/users/google', ['id_token' => 'google-id-token'])
            ->assertStatus(503)
            ->assertJson(['message' => 'Não foi possível validar o token no Google']);
    }

    public function test_google_login_requires_an_id_token(): void
    {
        $this->postJson('/api/users/google', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_token']);
    }

    public function test_google_login_does_not_link_an_email_already_bound_to_another_google_account(): void
    {
        User::factory()->create([
            'email' => 'google@example.com',
            'google_id' => 'another-google-user',
        ]);
        $this->fakeGoogleToken($this->googleClaims());

        $this->postJson('/api/users/google', ['id_token' => 'google-id-token'])
            ->assertStatus(409)
            ->assertJson(['message' => 'Este email já está vinculado a outra conta Google']);
    }

    public function test_password_login_rejects_a_google_only_account_without_a_password(): void
    {
        $this->fakeGoogleToken($this->googleClaims());
        $this->postJson('/api/users/google', ['id_token' => 'google-id-token'])->assertStatus(200);

        $this->postJson('/api/users/login', [
            'email' => 'google@example.com',
            'password' => self::PASSWORD,
        ])->assertStatus(400);
    }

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

    public function test_forgot_password_sends_a_reset_link_without_revealing_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->postJson('/api/users/forgot-password', ['email' => 'reset@example.com'])
            ->assertOk()
            ->assertJson(['message' => 'Se o email estiver cadastrado, você receberá um link para redefinir sua senha.']);

        Notification::assertSentTo($user, ResetPasswordNotification::class);

        $this->postJson('/api/users/forgot-password', ['email' => 'unknown@example.com'])
            ->assertOk()
            ->assertJson(['message' => 'Se o email estiver cadastrado, você receberá um link para redefinir sua senha.']);
    }

    public function test_forgot_password_email_links_to_the_configured_frontend(): void
    {
        config()->set('services.password_reset.frontend_url', 'https://homelink.example/reset-password');
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->postJson('/api/users/forgot-password', ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            return parse_url($url, PHP_URL_HOST) === 'homelink.example'
                && parse_url($url, PHP_URL_PATH) === '/reset-password'
                && $query['email'] === $user->email
                && isset($query['token']);
        });
    }

    public function test_reset_password_changes_password_and_revokes_existing_sessions(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);
        $token = Password::broker()->createToken($user);
        $sessionToken = $user->createToken('auth_token', ['auth_token'])->plainTextToken;

        $this->postJson('/api/users/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])
            ->assertOk()
            ->assertJson(['message' => 'Senha redefinida com sucesso.']);

        $this->assertTrue(Hash::check('nova-senha-123', $user->fresh()->password));
        $this->assertNull(PersonalAccessToken::findToken($sessionToken));
        $this->postJson('/api/users/login', [
            'email' => $user->email,
            'password' => 'nova-senha-123',
        ])->assertOk();
    }

    public function test_reset_password_rejects_invalid_or_reused_tokens(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);
        $token = Password::broker()->createToken($user);
        $payload = [
            'email' => $user->email,
            'token' => $token,
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ];

        $this->postJson('/api/users/reset-password', array_merge($payload, ['token' => 'invalid-token']))
            ->assertStatus(422);
        $this->postJson('/api/users/reset-password', $payload)->assertOk();
        $this->postJson('/api/users/reset-password', $payload)->assertStatus(422);
    }

    public function test_reset_password_requires_matching_password_confirmation(): void
    {
        $this->postJson('/api/users/reset-password', [
            'email' => 'reset@example.com',
            'token' => 'any-token',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'senha-diferente',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }
}
