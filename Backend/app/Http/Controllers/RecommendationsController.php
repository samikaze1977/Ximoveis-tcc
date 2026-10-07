<?php

namespace App\Http\Controllers;

use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RecommendationsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function trackAdvertisementClick(Request $request, string $advertisementId): \Illuminate\Http\JsonResponse
    {
        $preference = RecommendationService::recordAdvertisementClick((int) auth()->id(), (int) $advertisementId);

        return response()->json([
            'message' => 'Preferência atualizada com sucesso.',
            'data' => $preference,
        ], 200);
    }

    public function properties(Request $request)
    {
        $filters = $request->all();
        $results = RecommendationService::filterPropertiesForUser($filters, (int) auth()->id());

        return response()->json($results, 200);
    }

    public function services(Request $request)
    {
        $filters = $request->all();
        $results = RecommendationService::filterServicesForUser($filters, (int) auth()->id());

        return response()->json($results, 200);
    }
}
