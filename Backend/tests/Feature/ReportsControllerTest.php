<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\BusinessType;
use App\Enum\ReportStatus;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Property;
use App\Models\Report;
use App\Models\User;
use App\Services\AdvertisementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Denúncia de anúncio. Antes a tela exibia "Denúncia Realizada!" sem enviar
 * nada; aqui o que se garante é que ela seja gravada, pendente, em nome de
 * quem está autenticado — e só uma vez enquanto estiver aberta.
 */
class ReportsControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $reporter;

    private Advertisement $advertisement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->reporter = User::factory()->create();
        $this->advertisement = $this->advertisementOf($this->owner);
    }

    private function advertisementOf(User $user, array $attributes = []): Advertisement
    {
        $ad = Advertisement::factory()->create(array_merge([
            'created_by' => $user->id,
            'city_id' => City::factory(),
        ], $attributes));

        Property::factory()->create([
            'advertisement_id' => $ad->id,
            'business_type' => BusinessType::SALE,
        ]);

        return $ad->fresh();
    }

    private function authenticate(User $user): void
    {
        $this->withHeader(
            'Authorization',
            'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken
        );
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'advertisement_id' => $this->advertisement->id,
            'reason' => 'scam',
            'details' => 'Pediu um depósito antecipado antes da visita.',
        ], $overrides);
    }

    public function test_guests_cannot_report(): void
    {
        $this->postJson('/api/reports', $this->payload())->assertStatus(401);

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_it_records_a_pending_report_for_the_authenticated_account(): void
    {
        $this->authenticate($this->reporter);

        $this->postJson('/api/reports', $this->payload())
            ->assertStatus(201)
            ->assertJsonStructure(['message', 'report_id']);

        $this->assertDatabaseHas('reports', [
            'user_id' => $this->reporter->id,
            'advertisement_id' => $this->advertisement->id,
            'reason' => 'scam',
            'details' => 'Pediu um depósito antecipado antes da visita.',
            'status' => ReportStatus::Pending->value,
        ]);
    }

    /**
     * Quem denuncia sai do token: aceitar o user_id do corpo permitiria
     * denunciar em nome de outra conta.
     */
    public function test_it_ignores_a_user_id_sent_by_the_client(): void
    {
        $this->authenticate($this->reporter);

        $this->postJson('/api/reports', $this->payload(['user_id' => $this->owner->id]))
            ->assertStatus(201);

        $this->assertDatabaseHas('reports', ['user_id' => $this->reporter->id]);
        $this->assertDatabaseMissing('reports', ['user_id' => $this->owner->id]);
    }

    /** O status também é do servidor: a denúncia não nasce já "procedente". */
    public function test_the_status_cannot_be_chosen_by_the_client(): void
    {
        $this->authenticate($this->reporter);

        $this->postJson('/api/reports', $this->payload(['status' => ReportStatus::APPROPRIATE->value]))
            ->assertStatus(201);

        $this->assertDatabaseHas('reports', ['status' => ReportStatus::Pending->value]);
    }

    public function test_it_requires_a_reason_from_the_list(): void
    {
        $this->authenticate($this->reporter);

        $this->postJson('/api/reports', $this->payload(['reason' => 'nao-gostei']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');
    }

    public function test_it_requires_a_description_with_some_substance(): void
    {
        $this->authenticate($this->reporter);

        $this->postJson('/api/reports', $this->payload(['details' => 'ruim']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('details');
    }

    public function test_an_owner_cannot_report_their_own_advertisement(): void
    {
        $this->authenticate($this->owner);

        $this->postJson('/api/reports', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('advertisement_id');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_a_second_open_report_is_refused(): void
    {
        $this->authenticate($this->reporter);

        $this->postJson('/api/reports', $this->payload())->assertStatus(201);

        $this->postJson('/api/reports', $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('error', 'report_already_open');

        $this->assertDatabaseCount('reports', 1);
    }

    /** Encerrada a anterior, a pessoa pode denunciar de novo se o problema voltar. */
    public function test_a_new_report_is_accepted_once_the_previous_one_is_closed(): void
    {
        Report::forceCreate($this->payload([
            'user_id' => $this->reporter->id,
            'status' => ReportStatus::CLOSED,
        ]));

        $this->authenticate($this->reporter);

        $this->postJson('/api/reports', $this->payload())->assertStatus(201);

        $this->assertDatabaseCount('reports', 2);
    }

    public function test_a_paused_advertisement_cannot_be_reported(): void
    {
        $paused = $this->advertisementOf($this->owner, ['status' => AdvertisementStatus::PAUSED]);

        $this->authenticate($this->reporter);

        $this->postJson('/api/reports', $this->payload(['advertisement_id' => $paused->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('advertisement_id');
    }

    public function test_deleting_the_advertisement_removes_its_reports(): void
    {
        Report::forceCreate($this->payload([
            'user_id' => $this->reporter->id,
            'status' => ReportStatus::Pending,
        ]));

        AdvertisementService::deleteAdvertisement($this->advertisement->load(['property', 'service', 'medias']));

        $this->assertDatabaseCount('reports', 0);
    }
}
