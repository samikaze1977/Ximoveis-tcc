<?php

namespace Tests\Feature;

use App\Enum\DocumenStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'cpf' => '12345678901',
        ], $overrides);
    }

    public function test_registration_succeeds_for_a_regular_document(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => 'Regular']);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(200)
            ->assertJson(['message' => 'Registro realizado com sucesso', 'token_type' => 'Bearer'])
            ->assertJsonStructure(['access_token']);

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

    public function test_registration_is_refused_when_the_api_is_down(): void
    {
        $this->fakeCpfApi(503);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(400);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }

    public function test_registration_is_refused_for_a_cancelled_document(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => DocumenStatus::CANCELED->value]);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(400);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }

    public function test_registration_is_refused_for_a_suspended_document(): void
    {
        $this->fakeCpfApi(['status' => 1, 'situacao' => DocumenStatus::SUSPENDED->value]);

        $this->postJson('/api/users', $this->payload())
            ->assertStatus(400);

        $this->assertDatabaseMissing('users', ['email' => 'fulano@example.com']);
    }
}
