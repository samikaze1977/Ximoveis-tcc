<?php

namespace Tests\Feature;

use App\Enum\DocumenStatus;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * "Continuar com o Google": o token do Google é conferido no servidor antes de
 * qualquer coisa, e a mesma rota entra numa conta existente ou cria uma nova
 * (com CPF e telefone, que o Google não informa).
 */
class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT_ID = 'test-client.apps.googleusercontent.com';

    private const TOKENINFO = 'https://oauth2.googleapis.com/tokeninfo*';

    private const CPF_API = 'api.cpfcnpj.com.br/*';

    //CPF com dígitos verificadores corretos
    private const CPF = '52998224725';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.google.client_id', self::CLIENT_ID);
    }

    private function claims(array $overrides = []): array
    {
        return array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => self::CLIENT_ID,
            'sub' => '108204268033311374519',
            'email' => 'Maria.Silva@gmail.com',
            'email_verified' => 'true',
            'name' => 'Maria Silva',
            'exp' => (string) (time() + 3000),
        ], $overrides);
    }

    private function fakeGoogle(array|int $claims, array|int|null $cpfApi = null): void
    {
        Http::fake([
            self::TOKENINFO => is_int($claims) ? Http::response(['error' => 'invalid_token'], $claims) : Http::response($claims),
            self::CPF_API => is_int($cpfApi)
                ? Http::response([], $cpfApi)
                : Http::response($cpfApi ?? ['status' => 1, 'situacao' => 'Regular']),
        ]);
    }

    private function google(array $payload = [])
    {
        return $this->postJson('/api/users/google', array_merge(['credential' => 'google-id-token'], $payload));
    }

    // --- conferência do token ------------------------------------------------

    public function test_the_token_is_sent_to_google_for_verification(): void
    {
        $this->fakeGoogle($this->claims());

        $this->google()->assertStatus(200);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'oauth2.googleapis.com/tokeninfo')
            && $request['id_token'] === 'google-id-token');
    }

    public function test_a_token_google_rejects_is_refused(): void
    {
        $this->fakeGoogle(400);

        $this->google(['cpf' => self::CPF, 'phone_number' => '11999998888'])
            ->assertStatus(400)
            ->assertJsonPath('error', 'google_token_invalid');

        $this->assertDatabaseCount('users', 0);
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function untrustedClaims(): array
    {
        return [
            'emitido para outro site' => [['aud' => 'outro-site.apps.googleusercontent.com']],
            'emissor que não é o Google' => [['iss' => 'https://evil.example.com']],
            'vencido' => [['exp' => '1000']],
            'e-mail não verificado pelo Google' => [['email_verified' => 'false']],
            'sem identificador' => [['sub' => '']],
            'sem e-mail' => [['email' => '']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('untrustedClaims')]
    public function test_a_token_that_cannot_be_trusted_is_refused(array $overrides): void
    {
        $this->fakeGoogle($this->claims($overrides));
        User::factory()->create(['email' => 'maria.silva@gmail.com', 'google_id' => '108204268033311374519']);

        $this->google()
            ->assertStatus(400)
            ->assertJsonPath('error', 'google_token_invalid')
            ->assertJsonMissingPath('access_token');
    }

    public function test_the_credential_is_required(): void
    {
        Http::fake();

        $this->postJson('/api/users/google', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['credential']);

        Http::assertNothingSent();
    }

    public function test_without_a_client_id_the_feature_is_off(): void
    {
        config()->set('services.google.client_id', null);
        Http::fake();

        $this->google()->assertStatus(503)->assertJsonPath('error', 'google_login_unavailable');

        Http::assertNothingSent();
    }

    public function test_google_being_unreachable_is_reported_as_unavailable(): void
    {
        Http::fake([self::TOKENINFO => Http::failedConnection()]);

        $this->google()->assertStatus(503)->assertJsonPath('error', 'google_login_unavailable');
    }

    // --- entrar numa conta que já existe -------------------------------------

    public function test_a_linked_account_signs_in_with_the_login_contract(): void
    {
        $this->fakeGoogle($this->claims());
        $user = User::factory()->create(['google_id' => '108204268033311374519']);

        $response = $this->google()
            ->assertStatus(200)
            ->assertJson(['message' => 'Usuário logado com sucesso', 'token_type' => 'Bearer'])
            ->assertJsonStructure(['access_token', 'user' => ['id', 'name', 'email', 'is_admin']])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonMissingPath('user.google_id')
            ->assertJsonMissingPath('user.password');

        //o token emitido serve para as rotas autenticadas
        $this->withHeader('Authorization', 'Bearer '.$response->json('access_token'))
            ->getJson("/api/users/{$user->id}")
            ->assertStatus(200);
    }

    public function test_the_token_carries_only_the_user_ability(): void
    {
        $this->fakeGoogle($this->claims());
        $user = User::factory()->create(['google_id' => '108204268033311374519']);

        $this->google()->assertStatus(200);

        $token = $user->tokens()->sole();
        $this->assertSame('auth_token', $token->name);
        $this->assertSame(['auth_token'], $token->abilities);
    }

    public function test_an_admin_gets_the_admin_token(): void
    {
        $this->fakeGoogle($this->claims());
        $user = User::factory()->create(['google_id' => '108204268033311374519']);
        $admin = new Admin();
        $admin->user_id = $user->id;
        $admin->granted_by = null;
        $admin->save();

        $this->google()->assertStatus(200)->assertJsonPath('user.is_admin', true);

        $token = $user->tokens()->sole();
        $this->assertSame('admin_token', $token->name);
        $this->assertSame(['admin_token'], $token->abilities);
    }

    public function test_an_account_with_a_verified_email_is_linked_on_first_google_sign_in(): void
    {
        $this->fakeGoogle($this->claims());
        $user = User::factory()->create(['email' => 'maria.silva@gmail.com']);

        $this->google()->assertStatus(200)->assertJsonPath('user.id', $user->id);

        $this->assertSame('108204268033311374519', $user->refresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_an_account_with_an_unverified_email_is_not_taken_over(): void
    {
        //alguém cadastrou este e-mail com uma senha e nunca o confirmou
        $this->fakeGoogle($this->claims());
        $user = User::factory()->unverified()->create(['email' => 'maria.silva@gmail.com']);

        $this->google(['cpf' => self::CPF, 'phone_number' => '11999998888'])
            ->assertStatus(409)
            ->assertJsonPath('error', 'google_account_not_linked')
            ->assertJsonMissingPath('access_token');

        $this->assertNull($user->refresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_an_account_linked_to_another_google_account_is_not_taken_over(): void
    {
        $this->fakeGoogle($this->claims());
        $user = User::factory()->create(['email' => 'maria.silva@gmail.com', 'google_id' => 'outra-conta-google']);

        $this->google()->assertStatus(409)->assertJsonMissingPath('access_token');

        $this->assertSame('outra-conta-google', $user->refresh()->google_id);
    }

    // --- criar a conta ---------------------------------------------------------

    public function test_a_new_google_account_is_asked_to_complete_the_registration(): void
    {
        $this->fakeGoogle($this->claims());

        $this->google()
            ->assertStatus(200)
            ->assertExactJson([
                'message' => 'Complete o cadastro para criar sua conta.',
                'registration_required' => true,
                'name' => 'Maria Silva',
                'email' => 'maria.silva@gmail.com',
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_cpf_and_phone_create_the_account_and_sign_in(): void
    {
        $this->fakeGoogle($this->claims());

        $response = $this->google(['cpf' => '529.982.247-25', 'phone_number' => '11999998888'])
            ->assertStatus(201)
            ->assertJson(['message' => 'Registro realizado com sucesso', 'token_type' => 'Bearer'])
            ->assertJsonStructure(['access_token', 'user' => ['id', 'name', 'email', 'is_admin']])
            ->assertJsonPath('user.email', 'maria.silva@gmail.com')
            ->assertJsonPath('user.name', 'Maria Silva');

        $user = User::sole();
        $this->assertSame(self::CPF, $user->cpf);
        $this->assertSame('11999998888', $user->phone_number);
        $this->assertSame('108204268033311374519', $user->google_id);
        $this->assertSame(DocumenStatus::REGULAR, $user->document_status);
        //o Google já confirmou o e-mail
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(['auth_token'], $user->tokens()->sole()->abilities);

        $this->withHeader('Authorization', 'Bearer '.$response->json('access_token'))
            ->getJson("/api/users/{$user->id}")
            ->assertStatus(200);
    }

    public function test_the_name_and_email_come_from_google_not_from_the_request(): void
    {
        $this->fakeGoogle($this->claims());

        $this->google([
            'cpf' => self::CPF,
            'phone_number' => '11999998888',
            'name' => 'Maria da Silva Souza',
            'email' => 'outra@pessoa.com',
        ])->assertStatus(201);

        $user = User::sole();
        //o nome pode ser ajustado no formulário; o e-mail é o que o Google confirmou
        $this->assertSame('Maria da Silva Souza', $user->name);
        $this->assertSame('maria.silva@gmail.com', $user->email);
    }

    public function test_the_second_sign_in_enters_the_account_just_created(): void
    {
        $this->fakeGoogle($this->claims());

        $this->google(['cpf' => self::CPF, 'phone_number' => '11999998888'])->assertStatus(201);
        $this->google()->assertStatus(200)->assertJsonPath('user.id', User::sole()->id);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_an_invalid_cpf_is_refused_before_the_cpf_api_is_called(): void
    {
        $this->fakeGoogle($this->claims());

        $this->google(['cpf' => '11111111111', 'phone_number' => '11999998888'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cpf']);

        $this->assertDatabaseCount('users', 0);
        Http::assertNothingSent();
    }

    public function test_cpf_and_phone_go_together(): void
    {
        $this->fakeGoogle($this->claims());

        $this->google(['cpf' => self::CPF])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone_number']);
    }

    public function test_a_cpf_or_phone_already_registered_is_refused(): void
    {
        $this->fakeGoogle($this->claims());
        User::factory()->create(['cpf' => self::CPF, 'phone_number' => '11999998888']);

        $this->google(['cpf' => self::CPF, 'phone_number' => '11999998888'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cpf', 'phone_number']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_document_the_cpf_api_refuses_does_not_create_the_account(): void
    {
        $this->fakeGoogle($this->claims(), ['status' => 1, 'situacao' => 'Cancelada']);

        $this->google(['cpf' => self::CPF, 'phone_number' => '11999998888'])->assertStatus(400);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_unreachable_cpf_api_is_reported_and_nothing_is_created(): void
    {
        Http::fake([
            self::TOKENINFO => Http::response($this->claims()),
            self::CPF_API => Http::failedConnection(),
        ]);

        $this->google(['cpf' => self::CPF, 'phone_number' => '11999998888'])
            ->assertStatus(503)
            ->assertJsonPath('error', 'cpf_api_unavailable');

        $this->assertDatabaseCount('users', 0);
    }

    // --- configuração para o front ---------------------------------------------

    public function test_the_front_end_learns_the_client_id_from_the_api(): void
    {
        $this->getJson('/api/users/google/config')
            ->assertStatus(200)
            ->assertExactJson(['enabled' => true, 'client_id' => self::CLIENT_ID]);
    }

    public function test_without_a_client_id_the_config_says_disabled(): void
    {
        config()->set('services.google.client_id', '  ');

        $this->getJson('/api/users/google/config')
            ->assertStatus(200)
            ->assertExactJson(['enabled' => false, 'client_id' => null]);
    }
}
