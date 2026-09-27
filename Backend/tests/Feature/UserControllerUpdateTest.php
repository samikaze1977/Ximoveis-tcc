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
}
