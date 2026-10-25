<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceStoreRequest;
use App\Http\Requests\ServiceUpdateRequest;
use App\Http\Requests\ServiceSearchRequest;
use App\Models\Advertisement;
use App\Models\Service;
use App\Services\ServiceService;
use App\Services\UserService;
use DB;
use Illuminate\Routing\Controller;
use App\Http\Requests\NaturalLanguageServiceSearchRequest;
use App\Services\NaturalLanguageServiceSearchService;
use RuntimeException;

class ServicesController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->except(['index', 'show']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(ServiceSearchRequest $request)
    {
        $services = ServiceService::search($request->validated());
        return response()->json($services, 200);
    }

    public function naturalLanguageSearch(
        NaturalLanguageServiceSearchRequest $request,
        NaturalLanguageServiceSearchService $searchService
    )
    {
        try {
            return response()->json(\App\Services\AiSearchResult::withCards($searchService->search($request->validated('text'))), 200);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage(), 'error' => 'ai_unavailable'], 503);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ServiceStoreRequest $request)
    {
        DB::transaction(function() use ($request) {
            $advertisement = ServiceService::prepareAdvertisement($request);
            $service = ServiceService::prepareService($request, $advertisement->id);
        });

        return response()->json([
            'message' => 'Serviço criado com sucesso',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $service = Service::whereHas('advertisement', fn ($ad) => $ad->where('status', \App\Enum\AdvertisementStatus::ACTIVE))->findOrFail($id);
        return response()->json($service, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ServiceUpdateRequest $request, string $id)
    {
        if (!ServiceService::isAdminOrOwner($id)) {
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        $service = Service::findOrFail($id);
        $advertisement = Advertisement::findOrFail($service->advertisement_id);

        DB::transaction(function() use ($request, $service, $advertisement) {
            $data = $request->validated();
            $service->update($data);

            //status é $guarded no modelo: a atualização em massa o ignoraria em silêncio
            $advertisement->fill(array_intersect_key($data, array_flip(['title', 'description', 'city_id'])));
            if (isset($data['status'])) {
                $advertisement->status = \App\Enum\AdvertisementStatus::from($data['status']);
            }
            $advertisement->save();
        });

        return response()->json([
            'message' => 'Serviço e anúncio atualizados com sucesso'
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $service = Service::findOrFail($id);
        $advertisement = Advertisement::findOrFail($service->advertisement_id);

        if (!ServiceService::isAdminOrOwner($id)) {
            return response()->json(['message' => 'Acesso negado'], 403);
        }

        DB::transaction(function() use ($service, $advertisement) {
            $service->delete();
            $advertisement->delete();
        });

        return response()->json([
            'message' => 'Serviço e anúncio deletado'
        ], 200);
    }
}
