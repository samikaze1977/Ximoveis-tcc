<?php

namespace Tests\Feature;

use App\Enum\DocumenStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Registration is the only place the external CPF API is consulted, so every
 * shape that API can answer with has to land on a defined outcome.
 */
class UserRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function fakeCpfApi(array|int $response): void
    {
        Http::fake([
            'api.cpfcnpj.com.br/*' => is_int($response)
                ? Http::response([], $response)
                : Http::response($response, 200),
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Fulano de Tal',
            'email' => 'fulano@example.com',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
            'phone_number' => '11999998888',
            //CPF com dígitos verificadores corretos (o cadastro confere o cálculo)
            'cpf' => '52998224725',
        ], $overrides);
    }

    public function test_registration_succeeds_for_a_regular_document(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => 'Regular']);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(200)
            ->assertJson(['message' => 'Registro realizado com sucesso', 'token_type' => 'Bearer'])
            ->assertJsonStructure(['access_token', 'user' => ['id', 'name', 'email']])
            ->assertJsonPath('user.email', 'fulano@example.com');

        $user = User::where('email', 'fulano@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame(DocumenStatus::REGULAR, $user->document_status);
        $this->assertNotNull($user->document_verified_on);
    }

    /**
     * The regression this item is about: DocumenStatus::from() threw a ValueError
     * on any 'situacao' outside the enum, turning a third-party surprise into a 500.
     */
    public function test_an_unknown_document_situation_is_refused_not_fatal(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => 'SITUACAO_QUE_NAO_EXISTE']);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(400)
            ->assertJson(['message' => 'CPF inválido ou falha na requisição a API']);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }

    public function test_a_missing_document_situation_is_refused_not_fatal(): void
    {
        $this->fakeCpfApi(['status' => 1]);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(400);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }

    public function test_registration_is_refused_when_the_api_reports_an_invalid_cpf(): void
    {
        $this->fakeCpfApi(['status' => 0]);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(400);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }

    public function test_registration_is_refused_when_the_api_answers_an_error_status(): void
    {
        $this->fakeCpfApi(503);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(400);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }

    /**
     * A transport failure — TLS, DNS, timeout, refused connection — produces no
     * response at all, so it never reached the checks above and escaped as a
     * 500. This is what a real registration hit when the local PHP had no CA
     * bundle configured (cURL error 60).
     */
    public function test_registration_reports_a_distinct_error_when_the_api_is_unreachable(): void
    {
        Http::fake(function () {
            throw new ConnectionException('cURL error 60: SSL certificate problem');
        });

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Não foi possível validar o CPF no momento. Tente novamente em instantes.',
                'error' => 'cpf_api_unavailable',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }

    /** Sem CPF_API_TOKEN no .env o problema é do servidor, não do CPF digitado. */
    public function test_a_missing_cpf_token_is_reported_as_unavailable_not_invalid(): void
    {
        config(['services.cpf.token' => null]);
        Http::fake();

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(503)
            ->assertJsonPath('error', 'cpf_api_unavailable');

        Http::assertNothingSent();
        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }

    /** The unreachable case must not be confused with an invalid document. */
    public function test_an_unreachable_api_is_not_reported_as_an_invalid_cpf(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $response = $this->postJson('/api/users', $this->payload());

        $this->assertNotSame(400, $response->status());
        $this->assertStringNotContainsString('CPF inválido', $response->getContent());
    }

    public function test_registration_is_refused_for_a_cancelled_document(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => DocumenStatus::CANCELED->value]);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(400);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }

    // --- CPF: formato e dígitos verificadores ----------------------------------

    public function test_a_formatted_cpf_is_normalized_before_the_external_check_and_storage(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => 'Regular']);

        $this->postJson('/api/users', $this->payload(['cpf' => '529.982.247-25']))->assertStatus(200);

        $this->assertDatabaseHas('users', ['email' => 'fulano@example.com', 'cpf' => '52998224725']);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/52998224725'));
    }

    public function test_a_cpf_with_wrong_check_digits_is_refused_without_calling_the_external_api(): void
    {
        Http::fake();

        foreach (['52998224724', '12345678901', '11111111111', '00000000000'] as $cpf) {
            $this->postJson('/api/users', $this->payload(['cpf' => $cpf]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('cpf')
                ->assertJsonPath('errors.cpf.0', 'O CPF informado não é válido');
        }

        Http::assertNothingSent();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_cpf_that_is_not_eleven_digits_is_refused(): void
    {
        Http::fake();

        foreach (['5299822472', '529982247250', 'abcdefghijk', '123'] as $cpf) {
            $this->postJson('/api/users', $this->payload(['cpf' => $cpf]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('cpf');
        }

        Http::assertNothingSent();
    }

    // --- senha: 8 a 72 (caracteres) e no máximo 72 bytes -------------------------

    public function test_a_password_must_have_at_least_eight_characters(): void
    {
        Http::fake();

        $this->postJson('/api/users', $this->payload(['password' => '1234567', 'password_confirmation' => '1234567']))
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'A senha deve ter no mínimo 8 caracteres');

        Http::assertNothingSent();
    }

    public function test_a_password_of_exactly_eight_and_exactly_seventy_two_characters_is_accepted(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => 'Regular']);

        $eight = str_repeat('a', 8);
        $this->postJson('/api/users', $this->payload(['password' => $eight, 'password_confirmation' => $eight]))
            ->assertStatus(200);

        $max = str_repeat('b', 72);
        $this->postJson('/api/users', $this->payload([
            'email' => 'outro@example.com',
            'phone_number' => '11999997777',
            'cpf' => '39053344705',
            'password' => $max,
            'password_confirmation' => $max,
        ]))->assertStatus(200);
    }

    public function test_a_password_over_seventy_two_characters_is_refused(): void
    {
        Http::fake();

        $long = str_repeat('a', 73);

        $this->postJson('/api/users', $this->payload(['password' => $long, 'password_confirmation' => $long]))
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'A senha deve ter no máximo 72 caracteres');
    }

    /** O bcrypt corta em 72 bytes: 40 letras acentuadas são 40 caracteres, mas 80 bytes. */
    public function test_a_password_over_seventy_two_bytes_is_refused_even_under_seventy_two_characters(): void
    {
        Http::fake();

        $accented = str_repeat('á', 40);

        $this->postJson('/api/users', $this->payload(['password' => $accented, 'password_confirmation' => $accented]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');

        Http::assertNothingSent();
    }

    public function test_a_password_of_exactly_seventy_two_bytes_with_accents_is_accepted(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => 'Regular']);

        $accented = str_repeat('á', 36); //72 bytes

        $this->postJson('/api/users', $this->payload(['password' => $accented, 'password_confirmation' => $accented]))
            ->assertStatus(200);
    }

    public function test_registration_is_refused_for_a_suspended_document(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => DocumenStatus::SUSPENDED->value]);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(400);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }
}
