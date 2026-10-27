<?php

namespace Database\Factories;

use App\Enum\MediaType;
use App\Models\Advertisement;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * Mesmos ids de foto que o front já usa nos dados de exemplo, para que os
     * anúncios semeados tenham a mesma aparência da home.
     */
    public const PHOTO_IDS = [
        '1613977257363-707ba9348227',
        '1600607687939-ce8a6c25118c',
        '1522708323590-d24dbb6b0267',
        '1449844908441-8829872d2607',
        '1512917774080-9991f1c4c750',
        '1613490493576-7fde63acd811',
        '1556911220-e15b29be8c8f',
        '1556909212-d5b604d0c90d',
        '1600585154340-be6161a56a0c',
        '1502005229762-cf1b2da7c5d6',
    ];

    public static function photoUrl(string $photoId): string
    {
        return "https://images.unsplash.com/photo-{$photoId}?auto=format&fit=crop&w=800&h=600&q=80";
    }

    public function definition(): array
    {
        return [
            'advertisement_id' => Advertisement::factory(),
            'media_type' => MediaType::IMAGE,
            'url' => self::photoUrl(fake()->randomElement(self::PHOTO_IDS)),
            'order' => 1,
        ];
    }
}
