<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FavoriteControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_if_the_favorite_advertisement_is_saved_on_database(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['auth_token']);

        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Anúncio 1',
            'description' => 'Primeiro anúncio',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $payload = [
            'advertisement_id' => $advertisement->id
        ];

        $response = $this->postJson('/api/favorites', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('favorites', [
            'user_id' => auth()->user()->id,
            'advertisement_id' => $advertisement->id
        ]);
    }

    public function test_if_the_the_favorite_is_deleted_from_database(){
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['auth_token']);

        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Anúncio 1',
            'description' => 'Primeiro anúncio',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $favorite = Favorite::create([
            'user_id' => auth()->user()->id,
            'advertisement_id' => $advertisement->id
        ]);

        $response = $this->deleteJson('/api/favorites/' . $advertisement->id);

        $response->assertStatus(200);
        $this->assertDatabaseMissing('favorites', [
            'user_id' => strval(auth()->user()->id),
            'advertisement_id' => strval($advertisement->id)
        ]);
    }

    public function test_if_index_get_favorites_advertisements_from_authenticated_user(){
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['auth_token']);

        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement0 = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Anúncio 1',
            'description' => 'Primeiro anúncio',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $advertisement1 = Advertisement::forceCreate([
            'created_by' => User::factory()->create()->id,
            'city_id' => $city->id,
            'title' => 'Anúncio 2',
            'description' => 'Primeiro anúncio',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $favorite = Favorite::create([
            'user_id' => auth()->user()->id,
            'advertisement_id' => $advertisement0->id
        ]);

        $favorite = Favorite::create([
            'user_id' => auth()->user()->id,
            'advertisement_id' => $advertisement1->id
        ]);

        $response = $this->getJson('/api/favorites');
        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['title' => 'Anúncio 1'])
            ->assertJsonFragment(['title' => 'Anúncio 2']);
    }
}
