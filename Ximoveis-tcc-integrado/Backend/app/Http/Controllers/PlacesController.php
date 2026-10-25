<?php

namespace App\Http\Controllers;

use App\Http\Requests\NearbyPlacesRequest;
use App\Services\MapboxPlacesService;
use Illuminate\Routing\Controller;
use RuntimeException;

class PlacesController extends Controller
{
    public function nearby(NearbyPlacesRequest $request, MapboxPlacesService $service)
    {
        try {
            return response()->json($service->searchNearby(
                latitude: (float) $request->validated('latitude'),
                longitude: (float) $request->validated('longitude'),
                keyword: (string) $request->validated('keyword'),
                radius: (int) ($request->validated('radius') ?? 1000),
                type: $request->validated('type'),
                maxResults: (int) ($request->validated('max_results') ?? 5),
            ), 200);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }
    }
}
