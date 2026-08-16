<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sanctum splits the 'ability:a,b' middleware parameter on the comma without
 * trimming, so 'ability:a, b' registers a literal " b" that no token can ever
 * satisfy. That typo is invisible while tokens carry the '*' ability and turns
 * into a hard 403 the moment abilities are granted explicitly.
 */
class TokenAbilityTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        $user = User::factory()->create();

        $admin = new Admin();
        $admin->user_id = $user->id;
        $admin->granted_by = null;
        $admin->save();

        return $user->createToken('admin_token', ['admin_token'])->plainTextToken;
    }

    /**
     * Static guard: catches the typo anywhere under app/, not just in the two
     * controllers where it was found. A functional test only covers the routes
     * someone remembered to write a test for.
     */
    public function test_no_ability_middleware_declares_a_padded_token_name(): void
    {
        $offenders = [];

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(app_path(), \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            foreach (file($file->getPathname()) as $number => $line) {
                if (preg_match('/\bability:([^\'"]+)/', $line, $match) !== 1) {
                    continue;
                }

                foreach (explode(',', $match[1]) as $ability) {
                    if ($ability !== trim($ability)) {
                        $offenders[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname())
                            .':'.($number + 1).' -> '.var_export($ability, true);
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "Whitespace around an ability name makes it unmatchable:\n".implode("\n", $offenders));
    }

    /**
     * Functional counterpart on the one resource route that actually exercises
     * the 'auth_token,admin_token' pair. 422 means the request cleared the
     * ability middleware and reached validation; 403 is the regression.
     */
    public function test_an_admin_token_clears_the_ability_gate_on_properties(): void
    {
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken())
            ->postJson('/api/properties', [])
            ->assertStatus(422);
    }

    public function test_a_plain_token_clears_the_ability_gate_on_properties(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth_token', ['auth_token'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/properties', [])
            ->assertStatus(422);
    }

    public function test_properties_writes_still_require_authentication(): void
    {
        $this->postJson('/api/properties', [])->assertStatus(401);
    }
}
