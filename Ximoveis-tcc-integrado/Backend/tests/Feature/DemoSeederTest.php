<?php

namespace Tests\Feature;

use App\Enum\MediaType;
use App\Models\Advertisement;
use App\Models\Media;
use Database\Seeders\DbSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Os dados de demonstração abrem o sistema em outro PC (scripts/instalar.ps1):
 * sem foto, a vitrine inteira aparecia com o card vazio.
 */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_demo_advertisement_gets_photos_and_reseeding_duplicates_nothing(): void
    {
        Storage::fake('public');

        $this->seed(DbSeeder::class);
        $this->seed(DemoSeeder::class);

        $ads = Advertisement::with('medias')->get();
        $this->assertGreaterThan(15, $ads->count());
        foreach ($ads as $ad) {
            $cover = $ad->medias->firstWhere('media_type', MediaType::IMAGE);
            $this->assertNotNull($cover, "Anúncio {$ad->id} sem foto");
            Storage::disk('public')->assertExists(substr($cover->url, strlen('/storage/')));
        }

        $counts = [Advertisement::count(), Media::count()];
        $this->seed(DbSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertSame($counts, [Advertisement::count(), Media::count()]);
    }

    public function test_the_cover_reaches_the_storefront(): void
    {
        Storage::fake('public');
        $this->seed(DbSeeder::class);
        $this->seed(DemoSeeder::class);

        $images = array_column($this->getJson('/api/advertisements')->assertOk()->json('data'), 'image');

        $this->assertNotContains(null, $images);
        $this->assertStringStartsWith('/storage/advertisements/demo-', $images[0]);
    }
}
