<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Property;
use App\Models\User;
use App\Models\User_preference;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecommendationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_updates_user_preferences_after_a_click(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'Campinas',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement = Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Apartamento com área ampla',
            'description' => 'Apartamento para família',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Property::create([
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::APARTMENT->value,
            'price' => 420000.00,
            'area' => 90.00,
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 1,
            'neighborhood' => 'Centro',
            'address' => 'Rua das Flores, 100',
            'ambient_type' => AmbientType::WHOLE->value,
            'amenities' => json_encode(['Pool', 'Gym']),
            'coordinates' => ['-22.905', '-47.061'],
        ]);

        RecommendationService::recordAdvertisementClick($user->id, $advertisement->id);

        $preference = User_preference::where('user_id', $user->id)->first();

        $this->assertNotNull($preference);
        $this->assertSame($city->id, $preference->city_id);
        $this->assertSame(BusinessType::SALE, $preference->business_type);
        $this->assertSame(PropertyType::APARTMENT, $preference->property_type);
        $this->assertSame('Centro', $preference->neighborhood);
        $this->assertSame('Pool', $preference->amenities);
    }

    public function test_it_applies_user_preferences_in_property_filters(): void
    {
        $user = User::factory()->create();
        $city = City::create(['name' => 'Belo Horizonte', 'state' => 'Minas Gerais', 'acronym' => 'MG']);

        $matchAd = Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Casa ideal',
            'description' => 'Casa com suíte',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Property::create([
            'advertisement_id' => $matchAd->id,
            'business_type' => BusinessType::SALE->value,
            'property_type' => PropertyType::HOUSE->value,
            'price' => 350000.00,
            'area' => 120.00,
            'rooms' => 4,
            'bathrooms' => 3,
            'parking' => 2,
            'neighborhood' => 'Savassi',
            'address' => 'Rua da Casa, 10',
            'ambient_type' => AmbientType::PRIVATE->value,
            'amenities' => json_encode(['Pool']),
            'coordinates' => ['-19.9', '-43.9'],
        ]);

        $otherAd = Advertisement::create([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Apartamento diferente',
            'description' => 'Padrão não relacionado',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        Property::create([
            'advertisement_id' => $otherAd->id,
            'business_type' => BusinessType::RENT->value,
            'property_type' => PropertyType::APARTMENT->value,
            'price' => 1800.00,
            'area' => 40.00,
            'rooms' => 2,
            'bathrooms' => 1,
            'parking' => 0,
            'neighborhood' => 'Centro',
            'address' => 'Rua da Cidade, 77',
            'ambient_type' => AmbientType::WHOLE->value,
            'amenities' => json_encode([]),
            'coordinates' => ['-19.9', '-43.9'],
        ]);

        RecommendationService::recordAdvertisementClick($user->id, $matchAd->id);

        $filters = RecommendationService::mergePreferencesIntoFilters([], $user->id);
        $results = RecommendationService::filterPropertiesForUser($filters);

        $this->assertCount(1, $results);
        $this->assertSame($matchAd->id, $results->first()->advertisement_id);
    }
}
