<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Model::all() returns an Eloquent Collection, which has no paginate(), so
 * Model::all()->paginate(20) is a guaranteed BadMethodCallException at runtime.
 * The query builder has to do the paging: Model::paginate(20).
 */
class PaginationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Static guard across every controller — the functional tests only reach
     * the index actions that happen to be routed, and this pattern has already
     * slipped through twice.
     */
    public function test_no_controller_paginates_an_already_loaded_collection(): void
    {
        $offenders = [];

        foreach (glob(app_path('Http/Controllers/*.php')) as $path) {
            foreach (file($path) as $number => $line) {
                if (preg_match('/->(all|get)\(\)\s*->paginate\(/', $line) === 1) {
                    $offenders[] = basename($path).':'.($number + 1).' -> '.trim($line);
                }
            }
        }

        $this->assertSame([], $offenders, "paginate() called on a Collection:\n".implode("\n", $offenders));
    }

    public function test_properties_index_returns_a_paginator_envelope(): void
    {
        $this->getJson('/api/properties')
            ->assertStatus(200)
            ->assertJsonStructure(['current_page', 'data', 'per_page', 'total'])
            ->assertJsonPath('per_page', 20);
    }

    public function test_properties_index_is_public(): void
    {
        // index/show are excluded from the auth middleware on this controller
        $this->getJson('/api/properties')->assertStatus(200);
    }
}
