<?php

namespace Tests\Feature;

use App\Enum\BusinessType;
use App\Enum\MediaType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Media;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Modelo 3D do imóvel, opcional no formulário de anúncio.
 *
 * Ele mora na mesma tabela das fotos, e é daí que vem o risco coberto aqui: um
 * .glb não pode virar a capa do card nem entrar na galeria da página pública.
 */
class Advertisement3DModelTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->city = City::factory()->create();
        $this->owner = User::factory()->create();
    }

    private function authenticate(User $user): void
    {
        $this->withHeader(
            'Authorization',
            'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken
        );
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'ad_type' => 'sale',
            'title' => 'Casa com tour virtual',
            'city_id' => $this->city->id,
            'price' => 850000,
            'property_type' => 'House',
            'ambient_type' => 'Whole',
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 2,
            'neighborhood' => 'Centro',
        ], $overrides);
    }

    private function existingProperty(): Advertisement
    {
        $advertisement = Advertisement::factory()->create([
            'created_by' => $this->owner->id,
            'city_id' => $this->city->id,
        ]);

        Property::factory()->create([
            'advertisement_id' => $advertisement->id,
            'business_type' => BusinessType::SALE,
        ]);

        return $advertisement;
    }

    public function test_the_model_is_optional(): void
    {
        $this->authenticate($this->owner);

        $this->postJson('/api/advertisements', $this->payload())->assertStatus(201);

        $this->assertSame(0, Media::where('media_type', MediaType::MODEL_3D)->count());
    }

    public function test_it_stores_the_model_sent_with_a_new_advertisement(): void
    {
        $this->authenticate($this->owner);

        $this->post('/api/advertisements', $this->payload([
            'model_3d' => UploadedFile::fake()->create('casa.glb', 200),
        ]), ['Accept' => 'application/json'])->assertStatus(201);

        $media = Media::where('media_type', MediaType::MODEL_3D)->firstOrFail();

        $this->assertStringStartsWith('/storage/models/', $media->url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $media->url));
    }

    /**
     * Um .glb chega como application/octet-stream, e nomear o arquivo pela
     * extensão adivinhada do MIME o transformaria em .bin — inútil para o visor
     * 3D que vai buscá-lo.
     */
    public function test_it_keeps_the_model_extension(): void
    {
        $this->authenticate($this->owner);

        $this->post('/api/advertisements', $this->payload([
            'model_3d' => UploadedFile::fake()->create('casa.glb', 200),
        ]), ['Accept' => 'application/json'])->assertStatus(201);

        $this->assertStringEndsWith('.glb', Media::where('media_type', MediaType::MODEL_3D)->firstOrFail()->url);
    }

    public function test_it_refuses_a_file_that_is_not_a_3d_model(): void
    {
        $this->authenticate($this->owner);

        $this->post('/api/advertisements', $this->payload([
            'model_3d' => UploadedFile::fake()->create('planta.pdf', 100, 'application/pdf'),
        ]), ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('model_3d');
    }

    /** O .glb divide a tabela com as fotos e não pode ser confundido com uma. */
    public function test_the_model_never_becomes_the_card_cover(): void
    {
        $this->authenticate($this->owner);

        $this->post('/api/advertisements', $this->payload([
            'model_3d' => UploadedFile::fake()->create('casa.glb', 200),
        ]), ['Accept' => 'application/json'])->assertStatus(201);

        $this->getJson('/api/advertisements')
            ->assertStatus(200)
            ->assertJsonPath('data.0.image', null);
    }

    public function test_the_model_does_not_enter_the_public_gallery(): void
    {
        $advertisement = $this->existingProperty();
        Media::factory()->create([
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::IMAGE,
        ]);
        Media::factory()->create([
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::MODEL_3D,
            'url' => '/storage/models/casa.glb',
        ]);

        $this->getJson("/api/advertisements/{$advertisement->id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.images')
            ->assertJsonPath('data.model_3d', '/storage/models/casa.glb');
    }

    public function test_the_owner_adds_a_model_to_an_existing_advertisement(): void
    {
        $advertisement = $this->existingProperty();
        $this->authenticate($this->owner);

        $this->post("/api/advertisements/{$advertisement->id}", [
            '_method' => 'PUT',
            'model_3d' => UploadedFile::fake()->create('casa.glb', 200),
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $this->assertSame(1, $advertisement->medias()->where('media_type', MediaType::MODEL_3D)->count());
    }

    /** Dois modelos deixariam a página de detalhe sem saber qual exibir. */
    public function test_sending_a_new_model_replaces_the_previous_one(): void
    {
        $advertisement = $this->existingProperty();
        $this->authenticate($this->owner);

        Storage::disk('public')->put('models/antigo.glb', 'conteudo');
        Media::factory()->create([
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::MODEL_3D,
            'url' => '/storage/models/antigo.glb',
        ]);

        $this->post("/api/advertisements/{$advertisement->id}", [
            '_method' => 'PUT',
            'model_3d' => UploadedFile::fake()->create('novo.glb', 200),
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $this->assertSame(1, $advertisement->medias()->where('media_type', MediaType::MODEL_3D)->count());
        Storage::disk('public')->assertMissing('models/antigo.glb');
    }

    public function test_the_owner_removes_the_model(): void
    {
        $advertisement = $this->existingProperty();
        $this->authenticate($this->owner);

        Storage::disk('public')->put('models/casa.glb', 'conteudo');
        Media::factory()->create([
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::MODEL_3D,
            'url' => '/storage/models/casa.glb',
        ]);

        $this->putJson("/api/advertisements/{$advertisement->id}", ['remove_model_3d' => true])
            ->assertStatus(200);

        $this->assertSame(0, $advertisement->medias()->where('media_type', MediaType::MODEL_3D)->count());
        Storage::disk('public')->assertMissing('models/casa.glb');
    }

    /** A ordem das fotos não pode contar o modelo, que fica sempre em 0. */
    public function test_adding_a_photo_after_a_model_keeps_the_photo_order(): void
    {
        $advertisement = $this->existingProperty();
        $this->authenticate($this->owner);

        Media::factory()->create([
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::MODEL_3D,
            'url' => '/storage/models/casa.glb',
            'order' => 0,
        ]);

        $this->post("/api/advertisements/{$advertisement->id}", [
            '_method' => 'PUT',
            'images' => [UploadedFile::fake()->create('foto.jpg', 50, 'image/jpeg')],
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $photo = $advertisement->medias()->where('media_type', MediaType::IMAGE)->firstOrFail();
        $this->assertSame(1, $photo->order);
    }
}
