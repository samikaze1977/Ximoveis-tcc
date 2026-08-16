<?php

namespace Database\Factories;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Advertisement>
 */
class AdvertisementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'created_by' => User::factory(),
            'city_id' => City::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            //só anúncio ativo aparece nas listagens públicas
            'status' => AdvertisementStatus::ACTIVE,
            'type' => AdvertisementType::PROPERTY,
        ];
    }

    public function service(): static
    {
        return $this->state(fn () => ['type' => AdvertisementType::SERVICE]);
    }

    public function withStatus(AdvertisementStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
