<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/properties e /api/properties/{id} são rotas abertas. A página
 * pública do anúncio já omite endereço exato, CEP e coordenadas de propósito;
 * estas rotas os entregavam crus a qualquer um, sem token.
 */
class PropertyPublicRoutesTest extends TestCase
{
    use RefreshDatabase;

    private const PRIVATE_FIELDS = ['address', 'street', 'number', 'complement', 'postal_code', 'latitude', 'longitude'];

    public function test_the_listing_does_not_expose_the_exact_location(): void
    {
        Property::factory()->create([
            'address' => 'Rua Harmonia, 123',
            'postal_code' => '05435-000',
        ]);

        $response = $this->getJson('/api/properties')->assertStatus(200);
        $first = $response->json('data.0');

        foreach (self::PRIVATE_FIELDS as $field) {
            $this->assertArrayNotHasKey($field, $first, "o campo '$field' vazou na listagem");
        }

        $this->assertStringNotContainsString('Harmonia', $response->getContent());
        $this->assertStringNotContainsString('05435-000', $response->getContent());
    }

    public function test_the_detail_does_not_expose_the_exact_location(): void
    {
        $property = Property::factory()->create([
            'address' => 'Rua Harmonia, 123',
            'postal_code' => '05435-000',
        ]);

        $response = $this->getJson('/api/properties/'.$property->id)->assertStatus(200);

        foreach (self::PRIVATE_FIELDS as $field) {
            $response->assertJsonMissingPath($field);
        }
    }

    /** O que a vitrine já mostra continua vindo: o bairro é o nível público. */
    public function test_the_public_fields_are_still_there(): void
    {
        $property = Property::factory()->create(['neighborhood' => 'Pinheiros']);

        $this->getJson('/api/properties/'.$property->id)
            ->assertStatus(200)
            ->assertJsonPath('neighborhood', 'Pinheiros')
            ->assertJsonPath('rooms', $property->rooms);
    }
}
