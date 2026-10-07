<?php

namespace App\Services;

use App\Enum\Amenities;
use App\Models\Advertisement;
use App\Models\Property;
use App\Models\Service;
use App\Models\User_preference;

class RecommendationService
{
    public static function recordAdvertisementClick(int $userId, int $advertisementId): User_preference
    {
        $advertisement = Advertisement::findOrFail($advertisementId);
        $payload = self::extractPreferencePayload($userId, $advertisement);

        return User_preference::updateOrCreate(
            ['user_id' => $userId],
            $payload
        );
    }

    public static function mergePreferencesIntoFilters(array $filters, int $userId): array
    {
        $preferences = User_preference::where('user_id', $userId)->first();

        if (!$preferences) {
            return $filters;
        }

        $merged = $filters;

        $fieldMap = [
            'city_id' => 'city_id',
            'business_type' => 'business_type',
            'property_type' => 'property_type',
            'min_price' => 'minimun_price',
            'max_price' => 'maximum_price',
            'min_area' => 'minimun_area',
            'min_rooms' => 'minimun_rooms',
            'min_bathrooms' => 'minimun_bathrooms',
            'min_parking' => 'minimun_parking',
            'neighborhood' => 'neighborhood',
            'ambient_type' => 'ambient_type',
            'amenities' => 'amenities',
            'category' => 'service_category',
        ];

        foreach ($fieldMap as $filterKey => $preferenceKey) {
            if (array_key_exists($filterKey, $merged)) {
                continue;
            }

            $value = self::normalizePreferenceValue($preferences->{$preferenceKey} ?? null);

            if ($value === null || $value === '') {
                continue;
            }

            if ($filterKey === 'min_price') {
                $merged['min_price'] = (float) $value;
                continue;
            }

            if ($filterKey === 'max_price') {
                $merged['max_price'] = (float) $value;
                continue;
            }

            if ($filterKey === 'min_area') {
                $merged['min_area'] = (float) $value;
                continue;
            }

            if ($filterKey === 'min_rooms') {
                $merged['min_rooms'] = (int) $value;
                continue;
            }

            if ($filterKey === 'min_bathrooms') {
                $merged['min_bathrooms'] = (int) $value;
                continue;
            }

            if ($filterKey === 'min_parking') {
                $merged['min_parking'] = (int) $value;
                continue;
            }

            if ($filterKey === 'amenities') {
                $amenities = self::normalizeAmenityList($value);
                if (!empty($amenities)) {
                    $merged['amenities'] = array_values(array_unique(array_merge($merged['amenities'] ?? [], $amenities)));
                }
                continue;
            }

            $merged[$filterKey] = $value;
        }

        return $merged;
    }

    public static function filterPropertiesForUser(array $filters, ?int $userId = null): mixed
    {
        $resolvedFilters = $userId !== null ? self::mergePreferencesIntoFilters($filters, $userId) : $filters;

        $query = Property::query()
            ->join('advertisements', 'advertisements.id', '=', 'properties.advertisement_id')
            ->select('properties.*');

        if (isset($resolvedFilters['city_id'])) {
            $query->where('advertisements.city_id', $resolvedFilters['city_id']);
        }

        if (isset($resolvedFilters['business_type'])) {
            $query->where('properties.business_type', $resolvedFilters['business_type']);
        }

        if (isset($resolvedFilters['property_type'])) {
            $query->where('properties.property_type', $resolvedFilters['property_type']);
        }

        if (isset($resolvedFilters['min_price'])) {
            $query->where('properties.price', '>=', $resolvedFilters['min_price']);
        }

        if (isset($resolvedFilters['max_price'])) {
            $query->where('properties.price', '<=', $resolvedFilters['max_price']);
        }

        if (isset($resolvedFilters['min_area'])) {
            $query->where('properties.area', '>=', $resolvedFilters['min_area']);
        }

        if (isset($resolvedFilters['min_rooms'])) {
            $query->where('properties.rooms', '>=', $resolvedFilters['min_rooms']);
        }

        if (isset($resolvedFilters['min_bathrooms'])) {
            $query->where('properties.bathrooms', '>=', $resolvedFilters['min_bathrooms']);
        }

        if (isset($resolvedFilters['min_parking'])) {
            $query->where('properties.parking', '>=', $resolvedFilters['min_parking']);
        }

        if (isset($resolvedFilters['neighborhood'])) {
            $query->where('properties.neighborhood', 'like', '%' . $resolvedFilters['neighborhood'] . '%');
        }

        if (isset($resolvedFilters['ambient_type'])) {
            $query->where('properties.ambient_type', $resolvedFilters['ambient_type']);
        }

        $paginator = $query->orderBy('advertisements.created_at', 'desc')->paginate(20)->withQueryString();

        if (!empty($resolvedFilters['amenities'])) {
            $amenities = array_map('strtolower', array_map('strval', (array) $resolvedFilters['amenities']));

            $filtered = $paginator->getCollection()->filter(function ($property) use ($amenities) {
                $stored = $property->amenities;

                if (is_string($stored)) {
                    $stored = json_decode($stored, true) ?: [];
                }

                if (!is_array($stored)) {
                    $stored = [];
                }

                $stored = array_map('strtolower', array_map('strval', $stored));

                return !empty(array_intersect($amenities, $stored));
            });

            $paginator->setCollection($filtered);
        }

        return $paginator;
    }

    public static function filterServicesForUser(array $filters, ?int $userId = null): mixed
    {
        $resolvedFilters = $userId !== null ? self::mergePreferencesIntoFilters($filters, $userId) : $filters;

        $query = Service::query()
            ->join('advertisements', 'advertisements.id', '=', 'services.advertisement_id')
            ->select('services.*');

        if (isset($resolvedFilters['city_id'])) {
            $query->where('advertisements.city_id', $resolvedFilters['city_id']);
        }

        if (isset($resolvedFilters['category'])) {
            $query->where('services.category', 'like', '%' . $resolvedFilters['category'] . '%');
        }

        if (isset($resolvedFilters['min_price'])) {
            $query->where('services.price', '>=', $resolvedFilters['min_price']);
        }

        if (isset($resolvedFilters['max_price'])) {
            $query->where('services.price', '<=', $resolvedFilters['max_price']);
        }

        return $query->orderBy('advertisements.created_at', 'desc')->paginate(20)->withQueryString();
    }

    private static function extractPreferencePayload(int $userId, Advertisement $advertisement): array
    {
        $payload = ['user_id' => $userId];

        $payload['city_id'] = $advertisement->city_id;

        $property = Property::where('advertisement_id', $advertisement->id)->first();
        if ($property) {
            $payload['business_type'] = $property->business_type?->value ?? $property->business_type;
            $payload['property_type'] = $property->property_type?->value ?? $property->property_type;
            $payload['minimun_price'] = $property->price;
            $payload['maximum_price'] = $property->price;
            $payload['minimun_area'] = $property->area;
            $payload['minimun_rooms'] = $property->rooms;
            $payload['minimun_bathrooms'] = $property->bathrooms;
            $payload['minimun_parking'] = $property->parking;
            $payload['neighborhood'] = $property->neighborhood;
            $payload['ambient_type'] = $property->ambient_type?->value ?? $property->ambient_type;
            $payload['amenities'] = self::normalizeAmenityList($property->amenities);
        }

        $service = Service::where('advertisement_id', $advertisement->id)->first();
        if ($service) {
            $payload['service_category'] = $service->category;
            $payload['minimun_price'] = $service->price;
            $payload['maximum_price'] = $service->price;
        }

        return self::sanitizePayload($payload);
    }

    private static function sanitizePayload(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if ($key === 'amenities' && is_array($value)) {
                $payload[$key] = self::normalizeAmenityValue($value);
                continue;
            }

            if (is_string($value)) {
                $value = trim($value);
                if ($value === '') {
                    $payload[$key] = null;
                }
            }

            if (is_array($value)) {
                $normalized = array_values(array_filter(array_map('strval', $value), static fn ($item) => trim($item) !== ''));
                $payload[$key] = count($normalized) > 0 ? self::normalizeAmenityValue($normalized) : null;
            }
        }

        return array_filter($payload, static fn ($value) => $value !== null && $value !== '');
    }

    private static function normalizePreferenceValue(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if (is_array($value)) {
            return array_map(static fn ($item) => self::normalizePreferenceValue($item), $value);
        }

        return $value;
    }

    private static function normalizeAmenityValue(array $values): ?string
    {
        foreach ($values as $value) {
            $normalized = self::normalizeAmenityName($value);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return null;
    }

    private static function normalizeAmenityName(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $lower = strtolower(str_replace([' ', '_', '-'], '', $value));

        foreach (Amenities::cases() as $amenity) {
            if (strtolower(str_replace([' ', '_', '-'], '', $amenity->value)) === $lower) {
                return $amenity->value;
            }
        }

        return $value;
    }

    private static function normalizeAmenityList(mixed $value): array
    {
        if (is_array($value)) {
            $items = array_values(array_filter(array_map(static fn ($item) => self::normalizeAmenityName($item), $value), static fn ($item) => $item !== null && $item !== ''));
            return $items;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return self::normalizeAmenityList($decoded);
            }

            $items = array_map('trim', preg_split('/[,;]+/', $value) ?: []);
            $items = array_values(array_filter(array_map(static fn ($item) => self::normalizeAmenityName($item), $items), static fn ($item) => $item !== null && $item !== ''));
            return $items;
        }

        return [];
    }
}
