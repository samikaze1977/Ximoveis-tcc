<?php

namespace App\Services;

use App\Models\Advertisement;
use App\Enum\AdvertisementStatus;
use App\Http\Resources\AdvertisementListingResource;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class AiSearchResult
{
    public static function validateFilters(array $filters, array $rules): array
    {
        unset($filters['status']);
        // Um limite superior isolado também é uma busca válida.
        foreach ($rules as &$fieldRules) {
            $fieldRules = array_values(array_filter($fieldRules, fn ($rule) => ! is_string($rule) || ! str_starts_with($rule, 'gte:') || isset($filters[substr($rule, 4)])));
        }
        unset($fieldRules);
        $validator = Validator::make($filters, $rules);
        if ($validator->fails()) {
            throw new RuntimeException('Não foi possível interpretar os filtros. Reformule a busca.');
        }
        return $validator->validated();
    }

    public static function withCards(array $result): array
    {
        $ids = array_column($result['data'] ?? [], 'advertisement_id');
        $ads = Advertisement::whereIn('id', $ids)->where('status', AdvertisementStatus::ACTIVE)
            ->with(['property', 'service', 'city', 'medias'])->withIsFavoritedBy(request()->user())->get()->keyBy('id');
        $ordered = collect($ids)->map(fn ($id) => $ads->get($id))->filter()->values();
        $result['advertisements'] = AdvertisementListingResource::collection($ordered)->resolve();
        return $result;
    }
}
