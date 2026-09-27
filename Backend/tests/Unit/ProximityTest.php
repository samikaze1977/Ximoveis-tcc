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
        $this->assertNull(NearbyCategory::resolve('igreja', 'church'));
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
