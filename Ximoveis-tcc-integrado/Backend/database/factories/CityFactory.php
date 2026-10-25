<?php

namespace Database\Factories;

use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<City>
 */
class CityFactory extends Factory
{
    /** Capitais e cidades grandes, para os anúncios de teste soarem plausíveis. */
    private const CITIES = [
        ['São Paulo', 'São Paulo', 'SP'],
        ['Rio de Janeiro', 'Rio de Janeiro', 'RJ'],
        ['Belo Horizonte', 'Minas Gerais', 'MG'],
        ['Curitiba', 'Paraná', 'PR'],
        ['Porto Alegre', 'Rio Grande do Sul', 'RS'],
        ['Salvador', 'Bahia', 'BA'],
        ['Florianópolis', 'Santa Catarina', 'SC'],
        ['Campinas', 'São Paulo', 'SP'],
    ];

    public function definition(): array
    {
        [$name, $state, $acronym] = fake()->randomElement(self::CITIES);

        return [
            'name' => $name,
            'state' => $state,
            'acronym' => $acronym,
        ];
    }
}
