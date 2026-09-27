<?php

namespace Tests\Feature;

use App\Enum\AdvertisementStatus;
use App\Enum\AdvertisementType;
use App\Enum\Amenities;
use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\ContactType;
use App\Enum\MediaType;
use App\Enum\PropertyType;
use App\Enum\ReportStatus;
use App\Models\Advertisement;
use App\Models\Advertisement_tag;
use App\Models\City;
use App\Models\Contact;
use App\Models\Media;
use App\Models\Report;
use App\Models\Review;
use App\Models\Tag;
use App\Models\User;
use App\Models\User_preference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudControllersSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $this->withHeader('Authorization', 'Bearer '.$admin->createToken('admin_token', ['admin_token'])->plainTextToken);
    }

    public function test_cities_crud_flow(): void
    {
        $create = $this->postJson('/api/cities', [
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('name', 'São Paulo');

        $city = City::where('name', 'São Paulo')->first();
        $this->assertDatabaseHas('cities', ['id' => $city->id, 'name' => 'São Paulo']);

        $list = $this->getJson('/api/cities');
        $list->assertStatus(200)
            ->assertJsonFragment(['name' => 'São Paulo']);

        $show = $this->getJson('/api/cities/' . $city->id);
        $show->assertStatus(200)
            ->assertJsonPath('name', 'São Paulo');

        $update = $this->putJson('/api/cities/' . $city->id, ['name' => 'Campinas']);
        $update->assertStatus(200)
            ->assertJsonPath('name', 'Campinas');

        $delete = $this->deleteJson('/api/cities/' . $city->id);
        $delete->assertStatus(200);

        $this->assertDatabaseMissing('cities', ['id' => $city->id]);
    }

    public function test_contacts_crud_flow(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Anúncio de contato',
            'description' => 'Descrição de contato',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $create = $this->postJson('/api/contacts', [
            'advertisement_id' => $advertisement->id,
            'contact_type' => ContactType::PHONE->value,
            'contact_name' => 'Contato teste',
            'contact_value' => '+55 11 99999-0000',
            'order' => 1,
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('contact_name', 'Contato teste');

        $contact = Contact::where('contact_name', 'Contato teste')->first();
        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'contact_name' => 'Contato teste']);

        $list = $this->getJson('/api/contacts');
        $list->assertStatus(200);

        $show = $this->getJson('/api/contacts/' . $contact->id);
        $show->assertStatus(200)
            ->assertJsonPath('contact_name', 'Contato teste');

        $update = $this->putJson('/api/contacts/' . $contact->id, ['contact_name' => 'Contato atualizado']);
        $update->assertStatus(200)
            ->assertJsonPath('contact_name', 'Contato atualizado');

        $delete = $this->deleteJson('/api/contacts/' . $contact->id);
        $delete->assertStatus(200);

        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
    }

    public function test_medias_crud_flow(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Anúncio de mídia',
            'description' => 'Descrição de mídia',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $create = $this->postJson('/api/medias', [
            'advertisement_id' => $advertisement->id,
            'media_type' => MediaType::IMAGE->value,
            'url' => 'https://example.com/upload.png',
            'order' => 1,
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('url', 'https://example.com/upload.png');

        $media = Media::where('url', 'https://example.com/upload.png')->first();
        $this->assertDatabaseHas('medias', ['id' => $media->id, 'url' => 'https://example.com/upload.png']);

        $list = $this->getJson('/api/medias');
        $list->assertStatus(200);

        $show = $this->getJson('/api/medias/' . $media->id);
        $show->assertStatus(200)
            ->assertJsonPath('url', 'https://example.com/upload.png');

        $update = $this->putJson('/api/medias/' . $media->id, ['url' => 'https://example.com/upload-2.png']);
        $update->assertStatus(200)
            ->assertJsonPath('url', 'https://example.com/upload-2.png');

        $delete = $this->deleteJson('/api/medias/' . $media->id);
        $delete->assertStatus(200);

        $this->assertDatabaseMissing('medias', ['id' => $media->id]);
    }

    public function test_reports_crud_flow(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Anúncio de relatório',
            'description' => 'Descrição de relatório',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $create = $this->postJson('/api/reports', [
            'user_id' => $user->id,
            'advertisement_id' => $advertisement->id,
            'reason' => 'inappropriate',
            'details' => 'Conteúdo inadequado para publicação.',
            'status' => ReportStatus::Pending->value,
        ]);

        $create->assertStatus(201)
            ;

        $report = Report::where('reason', 'inappropriate')->first();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'reason' => 'inappropriate']);

        $list = $this->getJson('/api/reports');
        $list->assertStatus(200);

        $show = $this->getJson('/api/reports/' . $report->id);
        $show->assertStatus(200)
            ->assertJsonPath('reason', 'inappropriate');

        $update = $this->putJson('/api/reports/' . $report->id, ['status' => ReportStatus::CLOSED->value]);
        $update->assertStatus(200)
            ->assertJsonPath('status', ReportStatus::CLOSED->value);

        $delete = $this->deleteJson('/api/reports/' . $report->id);
        $delete->assertStatus(200);

        $this->assertDatabaseMissing('reports', ['id' => $report->id]);
    }

    public function test_reviews_crud_flow(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Anúncio de avaliação',
            'description' => 'Descrição de avaliação',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $create = $this->postJson('/api/reviews', [
            'user_id' => $user->id,
            'advertisement_id' => $advertisement->id,
            'score' => 5,
            'assessment' => 'Excelente anúncio',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('assessment', 'Excelente anúncio');

        $review = Review::where('assessment', 'Excelente anúncio')->first();
        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'assessment' => 'Excelente anúncio']);

        $list = $this->getJson('/api/reviews');
        $list->assertStatus(200);

        $show = $this->getJson('/api/reviews/' . $review->id);
        $show->assertStatus(200)
            ->assertJsonPath('assessment', 'Excelente anúncio');

        $update = $this->putJson('/api/reviews/' . $review->id, ['assessment' => 'Boa experiência']);
        $update->assertStatus(200)
            ->assertJsonPath('assessment', 'Boa experiência');

        $delete = $this->deleteJson('/api/reviews/' . $review->id);
        $delete->assertStatus(200);

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_tags_crud_flow(): void
    {
        $create = $this->postJson('/api/tags', [
            'name' => 'Casa',
            'slug' => 'casa',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('name', 'Casa');

        $tag = Tag::where('slug', 'casa')->first();
        $this->assertDatabaseHas('tags', ['id' => $tag->id, 'name' => 'Casa']);

        $list = $this->getJson('/api/tags');
        $list->assertStatus(200)
            ->assertJsonFragment(['name' => 'Casa']);

        $show = $this->getJson('/api/tags/' . $tag->id);
        $show->assertStatus(200)
            ->assertJsonPath('name', 'Casa');

        $update = $this->putJson('/api/tags/' . $tag->id, ['name' => 'Casa Nova']);
        $update->assertStatus(200)
            ->assertJsonPath('name', 'Casa Nova');

        $delete = $this->deleteJson('/api/tags/' . $tag->id);
        $delete->assertStatus(200);

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }

    public function test_user_preferences_crud_flow(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $create = $this->postJson('/api/user-preferences', [
            'user_id' => $user->id,
            'city_id' => $city->id,
            'business_type' => BusinessType::RENT->value,
            'property_type' => PropertyType::HOUSE->value,
            'minimun_price' => 100.00,
            'maximum_price' => 500.00,
            'minimun_area' => 50.00,
            'minimun_rooms' => 2,
            'minimun_bathrooms' => 1,
            'minimun_parking' => 1,
            'neighborhood' => 'Centro',
            'ambient_type' => AmbientType::WHOLE->value,
            'amenities' => Amenities::PARKING->value,
            'service_category' => 'Limpeza',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('neighborhood', 'Centro');

        $preference = User_preference::where('neighborhood', 'Centro')->first();
        $this->assertDatabaseHas('user_preferences', ['id' => $preference->id, 'neighborhood' => 'Centro']);

        $list = $this->getJson('/api/user-preferences');
        $list->assertStatus(200);

        $show = $this->getJson('/api/user-preferences/' . $preference->id);
        $show->assertStatus(200)
            ->assertJsonPath('neighborhood', 'Centro');

        $update = $this->putJson('/api/user-preferences/' . $preference->id, ['neighborhood' => 'Vila Nova']);
        $update->assertStatus(200)
            ->assertJsonPath('neighborhood', 'Vila Nova');

        $delete = $this->deleteJson('/api/user-preferences/' . $preference->id);
        $delete->assertStatus(200);

        $this->assertDatabaseMissing('user_preferences', ['id' => $preference->id]);
    }

    public function test_advertisement_tags_crud_flow(): void
    {
        $user = User::factory()->create();
        $city = City::create([
            'name' => 'São Paulo',
            'state' => 'São Paulo',
            'acronym' => 'SP',
        ]);

        $advertisement = Advertisement::forceCreate([
            'created_by' => $user->id,
            'city_id' => $city->id,
            'title' => 'Anúncio de tag',
            'description' => 'Descrição de tag',
            'status' => AdvertisementStatus::ACTIVE->value,
            'type' => AdvertisementType::PROPERTY->value,
        ]);

        $tag = Tag::create([
            'name' => 'Casa',
            'slug' => 'casa-tag',
        ]);

        $create = $this->postJson('/api/advertisement-tags', [
            'advertisement_id' => $advertisement->id,
            'tag_id' => $tag->id,
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('advertisement_id', $advertisement->id);

        $link = Advertisement_tag::where('advertisement_id', $advertisement->id)
            ->where('tag_id', $tag->id)
            ->first();

        $this->assertDatabaseHas('advertisement_tags', ['advertisement_id' => $advertisement->id, 'tag_id' => $tag->id]);

        $list = $this->getJson('/api/advertisement-tags');
        $list->assertStatus(200);

        $show = $this->getJson('/api/advertisement-tags/' . $link->id);
        $show->assertStatus(200)
            ->assertJsonPath('advertisement_id', $advertisement->id);

        $update = $this->putJson('/api/advertisement-tags/' . $link->id, ['tag_id' => $tag->id]);
        $update->assertStatus(200);

        $delete = $this->deleteJson('/api/advertisement-tags/' . $link->id);
        $delete->assertStatus(200);

        $this->assertDatabaseMissing('advertisement_tags', ['advertisement_id' => $advertisement->id, 'tag_id' => $tag->id]);
    }
}
