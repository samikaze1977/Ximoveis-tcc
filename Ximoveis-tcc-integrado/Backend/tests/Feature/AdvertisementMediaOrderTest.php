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
 * Na edição o dono reordena as fotos (`media_order`, ids na ordem desejada); a
 * primeira vira a capa dos cards. Fotos novas entram depois das que ficaram.
 */
class AdvertisementMediaOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->owner = User::factory()->create();

        $this->withHeader(
            'Authorization',
            'Bearer '.$this->owner->createToken('auth_token', ['auth_token'])->plainTextToken
        );
    }

    private function advertisementWithImages(int $count, ?User $owner = null): Advertisement
    {
        $advertisement = Advertisement::factory()->create([
            'created_by' => ($owner ?? $this->owner)->id,
            'city_id' => City::factory()->create()->id,
        ]);

        Property::factory()->create(['advertisement_id' => $advertisement->id, 'business_type' => BusinessType::SALE]);

        foreach (range(1, $count) as $order) {
            Media::factory()->create([
                'advertisement_id' => $advertisement->id,
                'media_type' => MediaType::IMAGE,
                'url' => "/storage/advertisements/foto-$order.jpg",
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

    /** @return list<int> ids das fotos na ordem gravada */
    private function imageIds(Advertisement $advertisement): array
    {
        return $advertisement->medias()->where('media_type', MediaType::IMAGE)->pluck('id')->all();
    }

    public function test_media_order_reorders_photos_and_changes_the_cover(): void
    {
        $advertisement = $this->advertisementWithImages(3);
        [$a, $b, $c] = $this->imageIds($advertisement);

        $this->update($advertisement, ['media_order' => [$c, $a, $b]])->assertStatus(200);

        $this->assertSame([$c, $a, $b], $this->imageIds($advertisement));

        $this->getJson('/api/advertisements?type=Property')
            ->assertOk()
            ->assertJsonPath('data.0.image', '/storage/advertisements/foto-3.jpg');
    }

    public function test_new_photos_go_after_the_reordered_ones(): void
    {
        $advertisement = $this->advertisementWithImages(2);
        [$a, $b] = $this->imageIds($advertisement);

        $this->update($advertisement, [
            'media_order' => [$b, $a],
            'images' => [UploadedFile::fake()->create('nova.jpg', 20, 'image/jpeg')],
        ])->assertStatus(200);

        $ids = $this->imageIds($advertisement);

        $this->assertCount(3, $ids);
        $this->assertSame([$b, $a], array_slice($ids, 0, 2));
    }

    public function test_removed_and_unlisted_photos_are_handled(): void
    {
        $advertisement = $this->advertisementWithImages(4);
        [$a, $b, $c, $d] = $this->imageIds($advertisement);

        //remove b, lista só d: d vira capa e a, c seguem na ordem antiga
        $this->update($advertisement, ['remove_media_ids' => [$b], 'media_order' => [$d, $b]])->assertStatus(200);

        $this->assertSame([$d, $a, $c], $this->imageIds($advertisement));
    }

    public function test_ids_from_another_advertisement_are_ignored(): void
    {
        $mine = $this->advertisementWithImages(2);
        $other = $this->advertisementWithImages(1, User::factory()->create());
        [$a, $b] = $this->imageIds($mine);
        [$foreign] = $this->imageIds($other);

        $this->update($mine, ['media_order' => [$foreign, $b, $a]])->assertStatus(200);

        $this->assertSame([$b, $a], $this->imageIds($mine));
        $this->assertSame(1, Media::find($foreign)->order);
    }

    public function test_media_order_must_be_a_list_of_integers(): void
    {
        $advertisement = $this->advertisementWithImages(1);

        $this->update($advertisement, ['media_order' => ['abc']])
            ->assertStatus(422)
            ->assertJsonValidationErrors('media_order.0');
    }
}
