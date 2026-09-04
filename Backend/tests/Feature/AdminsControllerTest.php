<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin(): void
    {
        $adminUser = $this->authenticateAsAdmin();
        $newAdminUser = User::factory()->create();

        $createResponse = $this->postJson('/api/admins', [
            'user_id' => $newAdminUser->id,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('message', 'Admin criado com sucesso');

        $createdAdmin = Admin::where('user_id', $newAdminUser->id)->firstOrFail();

        $this->assertDatabaseHas('admins', [
            'id' => $createdAdmin->id,
            'user_id' => $newAdminUser->id,
            'granted_by' => $adminUser->id,
        ]);
    }

    public function test_it_lists_admins(): void
    {
        $adminUser = $this->authenticateAsAdmin();
        $listedUser = User::factory()->create();
        $listedAdmin = Admin::create([
            'user_id' => $listedUser->id,
            'granted_by' => $adminUser->id,
        ]);

        $this->getJson('/api/admins')
            ->assertOk()
            ->assertJsonPath('data.0.id', $adminUser->id)
            ->assertJsonPath('data.1.id', $listedAdmin->id);
    }

    public function test_it_shows_an_admin(): void
    {
        $adminUser = $this->authenticateAsAdmin();

        $response = $this->getJson('/api/admins/' . $adminUser->id);

        $response->assertOk()
            ->assertJsonPath('id', $adminUser->id)
            ->assertJsonPath('user_id', $adminUser->id);
    }

    public function test_it_deletes_an_admin(): void
    {
        $adminUser = $this->authenticateAsAdmin();
        $adminToDeleteUser = User::factory()->create();
        $adminToDelete = Admin::create([
            'user_id' => $adminToDeleteUser->id,
            'granted_by' => $adminUser->id,
        ]);

        $this->deleteJson('/api/admins/' . $adminToDelete->id)
            ->assertOk()
            ->assertJsonPath('message', 'Admin deletado com sucesso');

        $this->assertDatabaseMissing('admins', ['id' => $adminToDelete->id]);
    }

    private function authenticateAsAdmin(): User
    {
        $adminUser = User::factory()->create();
        $this->createInitialAdmin($adminUser);
        Sanctum::actingAs($adminUser, ['admin_token']);

        return $adminUser;
    }

    private function createInitialAdmin(User $user): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');

        DB::table('admins')->insert([
            'id' => $user->id,
            'user_id' => $user->id,
            'granted_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::statement('PRAGMA foreign_keys = ON');
    }
}