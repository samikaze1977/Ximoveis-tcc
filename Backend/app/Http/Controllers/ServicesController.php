<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceStoreRequest;
use App\Http\Requests\ServiceUpdateRequest;
use App\Models\Advertisement;
use App\Models\Service;
use App\Services\ServiceService;
use App\Services\UserService;
use DB;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;

class ServicesController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token'])->except(['index', 'show']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $services = Service::paginate(30);
        return response()->json($services, 200);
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
        $service = Service::findOrFail($id);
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
            $service->update($request->validated());
            $advertisement->update($request->validated());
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
