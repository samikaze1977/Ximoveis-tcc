<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserControllerUpdateTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    public function test_it_rejects_a_cpf_change_without_changing_the_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Nome antigo',
            'cpf' => '12345678901',
        ]);

        Sanctum::actingAs($user, ['auth_token']);
        NotificationFacade::fake();
        Http::fake([
            'https://api.cpfcnpj.com.br/*' => Http::response([
                'status' => 1,
                'situacao' => 'Regular',
            ], 200),
        ]);

        $response = $this->putJson('/api/users/' . $user->id, [
            'name' => 'Nome atualizado',
            'cpf' => '98765432100',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('cpf');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nome antigo',
            'cpf' => '12345678901',
        ]);

        NotificationFacade::assertNothingSent();
    }

    // --- troca de senha: 8 a 72 caracteres, no máximo 72 bytes ----------------------

    private function changePassword(User $user, string $password)
    {
        Sanctum::actingAs($user, ['auth_token']);

        return $this->putJson('/api/users/'.$user->id, [
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    public function test_a_new_password_shorter_than_eight_characters_is_refused(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;

        $this->changePassword($user, '1234567')
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'A senha deve ter no mínimo 8 caracteres');

        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_a_new_password_over_seventy_two_characters_is_refused(): void
    {
        $user = User::factory()->create();

        $this->changePassword($user, str_repeat('a', 73))
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'A senha deve ter no máximo 72 caracteres');
    }

    public function test_a_new_password_over_seventy_two_bytes_is_refused_even_under_seventy_two_characters(): void
    {
        $user = User::factory()->create();

        $this->changePassword($user, str_repeat('é', 40))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_a_password_between_eight_and_seventy_two_bytes_is_accepted_and_can_log_in(): void
    {
        $user = User::factory()->create(['email' => 'troca@example.com']);

        $this->changePassword($user, 'nova-senha-123')->assertStatus(200);

        $this->postJson('/api/users/login', ['email' => 'troca@example.com', 'password' => 'nova-senha-123'])
            ->assertStatus(200);
    }

    /** Quem não troca a senha (perfil sem o campo) segue sem ser cobrado por ela. */
    public function test_updating_the_profile_without_a_password_is_unaffected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['auth_token']);

        $this->putJson('/api/users/'.$user->id, ['name' => 'Outro Nome'])->assertStatus(200);
    }

    /** O front pode devolver o CPF formatado junto com o perfil; é o mesmo CPF da conta. */
    public function test_the_users_own_cpf_is_accepted_even_when_formatted(): void
    {
        $user = User::factory()->create(['cpf' => '52998224725']);
        Sanctum::actingAs($user, ['auth_token']);

        $this->putJson('/api/users/'.$user->id, ['name' => 'Outro Nome', 'cpf' => '529.982.247-25'])
            ->assertStatus(200);

        $this->assertSame('52998224725', $user->fresh()->cpf);
    }
}
