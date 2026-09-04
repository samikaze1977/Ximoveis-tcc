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

    public function test_it_updates_the_user_and_sends_email_verification_notification(): void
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

        $response->assertOk()
            ->assertJsonPath('message', 'Usuário atualizado com sucesso');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nome atualizado',
            'cpf' => '98765432100',
        ]);

        NotificationFacade::assertSentTo($user, \Illuminate\Auth\Notifications\VerifyEmail::class);
    }
}