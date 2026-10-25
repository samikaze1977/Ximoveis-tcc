<?php

namespace Database\Factories;

use App\Enum\AmbientType;
use App\Enum\Amenities;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Models\Advertisement;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    private const NEIGHBOURHOODS = [
        'Vila Madalena', 'Pinheiros', 'Moema', 'Itaim Bibi', 'Morumbi',
        'Lapa', 'Consolação', 'Tatuapé', 'Jardins', 'Perdizes',
    ];

    public function definition(): array
    {
        $businessType = fake()->randomElement([BusinessType::SALE, BusinessType::RENT]);

        return [
            'advertisement_id' => Advertisement::factory(),
            'business_type' => $businessType,
            'property_type' => fake()->randomElement(PropertyType::cases()),
            'price' => $this->priceFor($businessType),
            'area' => fake()->numberBetween(28, 520),
            'rooms' => fake()->numberBetween(1, 5),
            'bathrooms' => fake()->numberBetween(1, 4),
            'parking' => fake()->numberBetween(0, 3),
            'neighborhood' => fake()->randomElement(self::NEIGHBOURHOODS),
            'postal_code' => fake()->numerify('#####-###'),
            'address' => fake()->streetName().', '.fake()->buildingNumber(),
            'ambient_type' => fake()->randomElement(AmbientType::cases()),
            'floor' => fake()->numberBetween(0, 20),
            'construction_year' => fake()->numberBetween(1970, 2025),
            'guest_capacity' => fake()->numberBetween(1, 8),
            'price_condominium' => fake()->randomFloat(2, 200, 2500),
            'price_urban_property_tax' => fake()->randomFloat(2, 80, 900),
            'amenities' => fake()->randomElements(Amenities::cases(), fake()->numberBetween(2, 5)),
        ];
    }

    /** Venda e aluguel vivem em ordens de grandeza diferentes. */
    private function priceFor(BusinessType $businessType): float
    {
        return $businessType === BusinessType::SALE
            ? fake()->randomFloat(2, 180_000, 2_500_000)
            : fake()->randomFloat(2, 1_200, 9_000);
    }

    public function forSale(): static
    {
        return $this->state(fn () => [
            'business_type' => BusinessType::SALE,
            'price' => $this->priceFor(BusinessType::SALE),
        ]);
    }

    public function forRent(): static
    {
        return $this->state(fn () => [
            'business_type' => BusinessType::RENT,
            'price' => $this->priceFor(BusinessType::RENT),
        ]);
    }
}
