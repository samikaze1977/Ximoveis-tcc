<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminsControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Creates a user plus its admins row and returns both, authenticating the
     * request with an 'admin_token' the way AuthController::login() would.
     */
    private function actingAsAdmin(): User
    {
        $user = User::factory()->create();

        $admin = new Admin();
        $admin->user_id = $user->id;
        $admin->granted_by = null;
        $admin->save();

        $this->withHeader('Authorization', 'Bearer '.$user->createToken('admin_token', ['admin_token'])->plainTextToken);

        return $user;
    }

    private function makeAdminRow(?int $grantedBy = null): Admin
    {
        $admin = new Admin();
        $admin->user_id = User::factory()->create()->id;
        $admin->granted_by = $grantedBy;
        $admin->save();

        return $admin;
    }

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admins')->assertStatus(401);
    }

    /**
     * The 'ability:admin_token' middleware is the only gate on this controller,
     * so a plain user token must not get through it.
     */
    public function test_index_is_forbidden_for_a_non_admin_token(): void
    {
        $user = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken)
            ->getJson('/api/admins')
            ->assertStatus(403);
    }

    /**
     * Guards the index() merge resolution: the discarded side called
     * Admin::all()->paginate(20), which blows up because Collection has no
     * paginate(). A passing paginator envelope proves the query builder is used.
     */
    public function test_index_returns_a_paginator_envelope(): void
    {
        $this->actingAsAdmin();
        $this->makeAdminRow();

        $this->getJson('/api/admins')
            ->assertStatus(200)
            ->assertJsonStructure(['current_page', 'data', 'per_page', 'total'])
            ->assertJsonPath('total', 2)
            ->assertJsonPath('per_page', 20);
    }

    public function test_show_returns_a_single_admin(): void
    {
        $this->actingAsAdmin();
        $admin = $this->makeAdminRow();

        $this->getJson('/api/admins/'.$admin->id)
            ->assertStatus(200)
            ->assertJsonPath('id', $admin->id)
            ->assertJsonPath('user_id', $admin->user_id);
    }

    public function test_show_returns_404_for_an_unknown_admin(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admins/99999')->assertStatus(404);
    }

    public function test_store_creates_an_admin_granted_by_the_current_user(): void
    {
        $granter = $this->actingAsAdmin();
        $promoted = User::factory()->create();

        $this->postJson('/api/admins', ['user_id' => $promoted->id])
            ->assertStatus(200)
            ->assertJson(['message' => 'Admin criado com sucesso']);

        $this->assertDatabaseHas('admins', [
            'user_id' => $promoted->id,
            'granted_by' => $granter->id,
        ]);
    }

    /**
     * Without validation the raw user_id reaches the insert and trips the
     * foreign key, surfacing as a 500 instead of a field error.
     */
    public function test_store_rejects_a_user_id_that_does_not_exist(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admins', ['user_id' => 99999])
            ->assertStatus(422)
            ->assertJsonValidationErrors('user_id');

        $this->assertDatabaseMissing('admins', ['user_id' => 99999]);
    }

    /**
     * A user is an admin or not; promoting the same one twice used to answer
     * 200 and leave a second row behind, which then showed up duplicated in
     * every admin listing.
     */
    public function test_store_rejects_a_user_who_is_already_an_admin(): void
    {
        $this->actingAsAdmin();
        $target = User::factory()->create();

        $this->postJson('/api/admins', ['user_id' => $target->id])->assertStatus(200);

        $this->postJson('/api/admins', ['user_id' => $target->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('user_id');

        $this->assertSame(1, Admin::where('user_id', $target->id)->count());
    }

    public function test_store_requires_a_user_id(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admins', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('user_id');
    }

    /**
     * granted_by stores auth()->user()->id, a users.id. The admins.id sequence
     * only coincides with it for the very first admin, so promoting someone
     * from any later admin account has to work just the same.
     */
    public function test_store_works_when_the_granters_user_id_is_not_an_admin_id(): void
    {
        // burn through two user ids so the granter's users.id can never match
        // the admins.id it is about to receive
        User::factory()->create();
        $target = User::factory()->create();
        $granter = User::factory()->create();

        $row = new Admin();
        $row->user_id = $granter->id;
        $row->granted_by = null;
        $row->save();

        $this->assertNotSame($granter->id, $row->id, 'the ids must diverge for this test to mean anything');

        $this->withHeader('Authorization', 'Bearer '.$granter->createToken('admin_token', ['admin_token'])->plainTextToken)
            ->postJson('/api/admins', ['user_id' => $target->id])
            ->assertStatus(200);

        $this->assertDatabaseHas('admins', [
            'user_id' => $target->id,
            'granted_by' => $granter->id,
        ]);
    }

    public function test_update_reassigns_the_admin_to_another_user(): void
    {
        $granter = $this->actingAsAdmin();
        $admin = $this->makeAdminRow();
        $newUser = User::factory()->create();

        $this->putJson('/api/admins/'.$admin->id, ['user_id' => $newUser->id])
            ->assertStatus(200)
            ->assertJson(['message' => 'Admin atualizado com sucesso']);

        $this->assertDatabaseHas('admins', [
            'id' => $admin->id,
            'user_id' => $newUser->id,
            'granted_by' => $granter->id,
        ]);
    }

    public function test_update_rejects_a_user_id_that_does_not_exist(): void
    {
        $this->actingAsAdmin();
        $admin = $this->makeAdminRow();

        $this->putJson('/api/admins/'.$admin->id, ['user_id' => 99999])
            ->assertStatus(422)
            ->assertJsonValidationErrors('user_id');

        $this->assertDatabaseHas('admins', [
            'id' => $admin->id,
            'user_id' => $admin->user_id,
        ]);
    }

    public function test_update_requires_a_user_id(): void
    {
        $this->actingAsAdmin();
        $admin = $this->makeAdminRow();

        $this->putJson('/api/admins/'.$admin->id, [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('user_id');
    }

    public function test_destroy_removes_the_admin(): void
    {
        $this->actingAsAdmin();
        $admin = $this->makeAdminRow();

        $this->deleteJson('/api/admins/'.$admin->id)
            ->assertStatus(200)
            ->assertJson(['message' => 'Admin deletado com sucesso']);

        $this->assertDatabaseMissing('admins', ['id' => $admin->id]);
    }
}
