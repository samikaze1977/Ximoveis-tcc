<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\ReportStatus;
use App\Models\Admin;
use App\Models\Advertisement;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Painel administrativo: só admin_token entra, a fila de denúncias traz o que
 * a moderação precisa para decidir, e revogar um admin corta o acesso na hora.
 */
class AdminPanelControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        Admin::create(['user_id' => $this->admin->id, 'granted_by' => $this->admin->id]);
    }

    private function actAs(User $user, string $tokenName): void
    {
        $this->withHeader('Authorization', 'Bearer '.$user->createToken($tokenName, [$tokenName])->plainTextToken);
    }

    private function reportOn(Advertisement $advertisement, ReportStatus $status = ReportStatus::Pending): Report
    {
        return Report::forceCreate([
            'user_id' => User::factory()->create()->id,
            'advertisement_id' => $advertisement->id,
            'reason' => 'scam',
            'details' => 'Pediu depósito antecipado.',
            'status' => $status,
        ]);
    }

    public function test_guests_and_regular_users_cannot_access_the_panel(): void
    {
        $this->getJson('/api/admin/overview')->assertStatus(401);

        $this->actAs(User::factory()->create(), 'auth_token');

        foreach (['overview', 'reports', 'advertisements', 'users'] as $section) {
            $this->getJson('/api/admin/'.$section)->assertStatus(403);
        }
    }

    public function test_overview_counts_reports_advertisements_and_users(): void
    {
        $advertisement = Advertisement::factory()->create();
        Advertisement::factory()->withStatus(AdvertisementStatus::PAUSED)->create();
        $this->reportOn($advertisement);
        $this->reportOn($advertisement, ReportStatus::Analysis);
        $this->reportOn($advertisement, ReportStatus::CLOSED);

        $this->actAs($this->admin, 'admin_token');

        $this->getJson('/api/admin/overview')
            ->assertOk()
            ->assertJsonPath('open_reports', 2)
            ->assertJsonPath('reports.Closed', 1)
            ->assertJsonPath('advertisements.Active', 1)
            ->assertJsonPath('advertisements.Paused', 1)
            ->assertJsonPath('admins', 1);
    }

    public function test_report_queue_lists_open_reports_with_advertisement_and_reporter(): void
    {
        $advertisement = Advertisement::factory()->create(['title' => 'Casa suspeita']);
        $open = $this->reportOn($advertisement);
        $this->reportOn($advertisement, ReportStatus::UNFOUNDED);

        $this->actAs($this->admin, 'admin_token');

        $response = $this->getJson('/api/admin/reports')->assertOk();

        $this->assertCount(1, $response->json('data'));
        $response->assertJsonPath('data.0.id', $open->id)
            ->assertJsonPath('data.0.advertisement.title', 'Casa suspeita')
            ->assertJsonPath('data.0.advertisement.owner.id', $advertisement->created_by)
            ->assertJsonPath('data.0.reporter.id', $open->user_id);

        $this->getJson('/api/admin/reports?status=Unfounded')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_upholding_a_report_can_take_the_advertisement_down(): void
    {
        $advertisement = Advertisement::factory()->create();
        $report = $this->reportOn($advertisement);

        $this->actAs($this->admin, 'admin_token');

        $this->patchJson('/api/admin/reports/'.$report->id, [
            'status' => ReportStatus::APPROPRIATE->value,
            'advertisement_status' => AdvertisementStatus::REJECTED->value,
        ])->assertOk();

        $this->assertSame(ReportStatus::APPROPRIATE, $report->fresh()->status);
        $this->assertSame(AdvertisementStatus::REJECTED, $advertisement->fresh()->status);
    }

    public function test_report_status_must_be_valid(): void
    {
        $report = $this->reportOn(Advertisement::factory()->create());

        $this->actAs($this->admin, 'admin_token');

        $this->patchJson('/api/admin/reports/'.$report->id, ['status' => 'Whatever'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_admin_sees_advertisements_in_any_status_and_can_moderate_them(): void
    {
        $paused = Advertisement::factory()->withStatus(AdvertisementStatus::PAUSED)->create();
        Advertisement::factory()->create();
        $this->reportOn($paused);

        $this->actAs($this->admin, 'admin_token');

        $this->getJson('/api/admin/advertisements?status=Paused')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $paused->id)
            ->assertJsonPath('data.0.open_reports_count', 1);

        $this->patchJson('/api/admin/advertisements/'.$paused->id.'/status', ['status' => 'Active'])->assertOk();

        $this->assertSame(AdvertisementStatus::ACTIVE, $paused->fresh()->status);
    }

    public function test_user_listing_does_not_expose_sensitive_fields(): void
    {
        $this->actAs($this->admin, 'admin_token');

        $user = $this->getJson('/api/admin/users')->assertOk()->json('data.0');

        $this->assertSame(['id', 'name', 'email', 'is_admin', 'advertisements_count', 'created_at'], array_keys($user));
    }

    public function test_admin_can_grant_admin_access(): void
    {
        $user = User::factory()->create();

        $this->actAs($this->admin, 'admin_token');

        $this->postJson('/api/admin/users/'.$user->id.'/admin')->assertStatus(201);
        $this->postJson('/api/admin/users/'.$user->id.'/admin')->assertStatus(409);

        $this->assertDatabaseHas('admins', ['user_id' => $user->id, 'granted_by' => $this->admin->id]);
    }

    public function test_revoking_admin_also_ends_their_admin_sessions(): void
    {
        $other = User::factory()->create();
        Admin::create(['user_id' => $other->id, 'granted_by' => $this->admin->id]);
        $other->createToken('admin_token', ['admin_token']);

        $this->actAs($this->admin, 'admin_token');

        $this->deleteJson('/api/admin/users/'.$other->id.'/admin')->assertOk();

        $this->assertDatabaseMissing('admins', ['user_id' => $other->id]);
        $this->assertSame(0, $other->tokens()->where('name', 'admin_token')->count());
    }

    public function test_admin_cannot_revoke_their_own_access(): void
    {
        $this->actAs($this->admin, 'admin_token');

        $this->deleteJson('/api/admin/users/'.$this->admin->id.'/admin')->assertStatus(422);

        $this->assertDatabaseHas('admins', ['user_id' => $this->admin->id]);
    }
}
