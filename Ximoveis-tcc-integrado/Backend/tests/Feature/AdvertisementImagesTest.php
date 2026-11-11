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
 * Até oito fotos por anúncio. O teto vale para o anúncio inteiro, não para cada
 * envio: sem a conta na edição, mandar oito fotos novas de cada vez passaria
 * de oito no total.
 */
class AdvertisementImagesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->city = City::factory()->create();
        $this->owner = User::factory()->create();

        $this->withHeader(
            'Authorization',
            'Bearer '.$this->owner->createToken('auth_token', ['auth_token'])->plainTextToken
        );
    }

    /** fake()->image() depende da extensão GD; para a regra `image` basta o MIME. */
    private function images(int $count): array
    {
        return array_map(
            fn (int $i) => UploadedFile::fake()->create("foto-$i.jpg", 20, 'image/jpeg'),
            range(1, $count)
        );
    }

    private function create(int $imageCount)
    {
        return $this->post('/api/advertisements', [
            'ad_type' => 'sale',
            'title' => 'Apartamento no centro',
            'city_id' => $this->city->id,
            'price' => 450000,
            'property_type' => 'Apartment',
            'ambient_type' => 'Whole',
            'rooms' => 2,
            'bathrooms' => 1,
            'parking' => 1,
            'area' => 90,
            'neighborhood' => 'Centro',
            'images' => $this->images($imageCount),
        ], ['Accept' => 'application/json']);
    }

    /** Anúncio do dono já publicado com N fotos. */
    private function advertisementWithImages(int $count): Advertisement
    {
        $advertisement = Advertisement::factory()->create([
            'created_by' => $this->owner->id,
            'city_id' => $this->city->id,
        ]);

        Property::factory()->create(['advertisement_id' => $advertisement->id, 'business_type' => BusinessType::SALE]);

        foreach (range(1, $count) as $order) {
            Media::factory()->create([
                'advertisement_id' => $advertisement->id,
                'url' => "/storage/advertisements/existente-$order.jpg",
                'order' => $order,
            ]);
        }

        return $advertisement;
    }

    private function update(Advertisement $advertisement, array $payload)
    {
        return $this->post(
            '/api/advertisements/'.$advertisement->id,
            ['_method' => 'PUT'] + $payload,
            ['Accept' => 'application/json']
        );
    }

    // --- criação ---------------------------------------------------------------

    public function test_eight_images_are_accepted_at_creation(): void
    {
        $this->create(8)->assertStatus(201);

        $this->assertSame(8, Advertisement::firstOrFail()->medias()->count());
    }

    public function test_a_ninth_image_is_refused_at_creation(): void
    {
        $this->create(9)->assertStatus(422)->assertJsonValidationErrors('images');

        $this->assertDatabaseCount('advertisements', 0);
        $this->assertDatabaseCount('medias', 0);
    }

    // --- edição --------------------------------------------------------------

    public function test_editing_cannot_push_an_advertisement_past_eight_images(): void
    {
        $advertisement = $this->advertisementWithImages(6);

        $this->update($advertisement, ['images' => $this->images(3)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('images');

        $this->assertSame(6, $advertisement->medias()->count());
    }

    public function test_editing_can_fill_the_advertisement_up_to_eight_images(): void
    {
        $advertisement = $this->advertisementWithImages(6);

        $this->update($advertisement, ['images' => $this->images(2)])->assertStatus(200);

        $this->assertSame(8, $advertisement->medias()->count());
    }

    /** Remover e adicionar no mesmo envio: as removidas abrem espaço. */
    public function test_removing_photos_makes_room_for_new_ones(): void
    {
        $advertisement = $this->advertisementWithImages(8);
        $leaving = $advertisement->medias()->limit(2)->pluck('id')->all();

        $this->update($advertisement, [
            'remove_media_ids' => $leaving,
            'images' => $this->images(2),
        ])->assertStatus(200);

        $this->assertSame(8, $advertisement->medias()->count());
        $this->assertDatabaseMissing('medias', ['id' => $leaving[0]]);
    }

    /** O modelo 3D sai por `remove_model_3d`; o id dele em `remove_media_ids` não o apaga. */
    public function test_remove_media_ids_never_removes_the_3d_model(): void
    {
        $advertisement = $this->advertisementWithImages(2);
        $model = Media::factory()->create([
            'advertisement_id' => $advertisement->id,
            'url' => '/storage/models/casa.glb',
            'media_type' => MediaType::MODEL_3D,
            'order' => 1,
        ]);
        $photo = $advertisement->medias()->where('media_type', MediaType::IMAGE)->firstOrFail();

        $this->update($advertisement, ['remove_media_ids' => [$model->id, $photo->id]])->assertStatus(200);

        $this->assertDatabaseHas('medias', ['id' => $model->id]);
        $this->assertDatabaseMissing('medias', ['id' => $photo->id]);
    }

    /**
     * Um anúncio antigo acima do teto continua editável no resto: o limite só é
     * cobrado quando chegam fotos novas.
     */
    public function test_an_advertisement_over_the_limit_can_still_be_edited(): void
    {
        $advertisement = $this->advertisementWithImages(9);

        $this->update($advertisement, ['title' => 'Título novo'])->assertStatus(200);

        $this->assertSame('Título novo', $advertisement->fresh()->title);
    }
}
