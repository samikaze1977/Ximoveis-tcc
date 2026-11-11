<?php

namespace Tests\Unit;

use App\Services\Proximity\Geo;
use App\Services\Proximity\NearbyCategory;
use PHPUnit\Framework\TestCase;

class ProximityTest extends TestCase
{
    public function test_it_resolves_the_category_from_gemini_type_or_portuguese_keyword(): void
    {
        $this->assertSame('beach', NearbyCategory::resolve('praia', 'beach')?->key);
        $this->assertSame('beach', NearbyCategory::resolve('praias', '')?->key);
        $this->assertSame('school', NearbyCategory::resolve('colégio', '')?->key);
        $this->assertSame('school', NearbyCategory::resolve('', 'kindergarten')?->key);
        $this->assertSame('fuel', NearbyCategory::resolve('posto de gasolina', 'gas_station')?->key);
        $this->assertSame('fuel', NearbyCategory::resolve('posto de combustível', '')?->key);
        $this->assertSame('church', NearbyCategory::resolve('igreja', 'church')?->key);
        $this->assertSame('bakery', NearbyCategory::resolve('padarias', '')?->key);
        $this->assertNull(NearbyCategory::resolve('cemitério', 'cemetery'));
    }

    public function test_anything_outside_the_catalog_uses_the_tags_suggested_by_the_ai(): void
    {
        $cemetery = NearbyCategory::fromAi('cemitério', [['key' => 'landuse', 'value' => 'cemetery']], null);

        $this->assertSame(['nwr["landuse"="cemetery"]'], $cemetery->osmSelectors);
        $this->assertTrue($cemetery->needsShape);
        $this->assertSame('cemitério', $cemetery->label);
        $this->assertTrue($cemetery->isMentionedIn('Casa em frente ao cemitério municipal'));
    }

    public function test_a_proper_name_searches_that_specific_place(): void
    {
        $mall = NearbyCategory::fromAi('shopping', [['key' => 'shop', 'value' => 'mall']], 'Shopping Iguatemi');

        //o tipo recorta pelo raio; o nome filtra depois, só esse conjunto
        $this->assertSame(['nwr["shop"="mall"]'], $mall->osmSelectors);
        $this->assertSame('Shopping Iguatemi', $mall->placeName);
        $this->assertSame('Shopping Iguatemi', $mall->label);

        //sem tipo válido, vale qualquer lugar com nome
        $unknown = NearbyCategory::fromAi('lugar', [], 'Casa de Pedra');
        $this->assertSame(['nwr["name"]'], $unknown->osmSelectors);
        $this->assertSame('Casa de Pedra', $unknown->placeName);
    }

    /** O que vem da IA não pode fechar aspas nem acrescentar comandos à consulta. */
    public function test_ai_output_cannot_inject_into_the_map_query(): void
    {
        $category = NearbyCategory::fromAi('x', [
            ['key' => 'amenity"];out;', 'value' => 'fuel'],
            ['key' => 'amenity', 'value' => 'fuel"];node(1);'],
            ['key' => 'password', 'value' => 'x'],
            'lixo',
        ], 'Iguatemi"];out body;');

        $this->assertSame([], $category->osmSelectors);
        $this->assertNull($category->placeName);
        $this->assertSame('x', $category->label);
    }

    public function test_similar_names_do_not_fall_into_the_wrong_category(): void
    {
        //"posto" sozinho não decide: posto de saúde é saúde
        $this->assertSame('health', NearbyCategory::resolve('posto de saúde', '')?->key);
        //bombeiros não são estação de metrô
        $this->assertNull(NearbyCategory::resolve('corpo de bombeiros', 'fire_station'));
        $this->assertSame('police', NearbyCategory::resolve('delegacia', 'police_station')?->key);
    }

    public function test_description_matching_uses_whole_words_with_plural(): void
    {
        $beach = NearbyCategory::resolve('praia', 'beach');
        $school = NearbyCategory::resolve('escola', 'school');
        $subway = NearbyCategory::resolve('metrô', 'subway');

        $this->assertTrue($beach->isMentionedIn('Casa a 200 m da PRAIA do Gonzaga'));
        $this->assertTrue($school->isMentionedIn('Duas escolas no bairro'));
        $this->assertTrue($school->isMentionedIn('Perto de um colegio tradicional'));
        //"Maria" e "mármore" não são mar; "metros" não é metrô
        $this->assertFalse($beach->isMentionedIn('Casa da Maria com piso de mármore'));
        $this->assertFalse($subway->isMentionedIn('Terreno de 300 metros quadrados'));
    }

    public function test_distance_is_measured_to_the_nearest_part_of_a_long_place(): void
    {
        //orla reta de ~2 km no sentido leste-oeste; a casa fica ~110 m ao norte do meio dela
        $shore = [[-23.9700, -46.3500], [-23.9700, -46.3300]];
        $house = [-23.9690, -46.3400];

        $this->assertEqualsWithDelta(110, Geo::distanceToPath($house, $shore), 5);
        //até o ponto mais próximo das pontas daria ~1 km: medir só vértices erraria
        $this->assertGreaterThan(900, Geo::distanceToPath($house, [$shore[0]]));
    }
}
