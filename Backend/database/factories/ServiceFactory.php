<?php

namespace Database\Factories;

use App\Models\Advertisement;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /** Mesmas categorias que o front já exibe em SERVICE_CATEGORIES. */
    public const CATEGORIES = [
        'Mudanças', 'Manutenção', 'Limpeza', 'Montagem', 'Reformas', 'Jardinagem',
    ];

    public function definition(): array
    {
        return [
            'advertisement_id' => Advertisement::factory()->service(),
            'category' => fake()->randomElement(self::CATEGORIES),
            'price' => fake()->randomFloat(2, 80, 3_000),
            'price_type_custom' => fake()->randomElement(['por hora', 'por diária', 'por serviço']),
        ];
    }
}
