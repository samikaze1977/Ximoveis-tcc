<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AdvertisementsController extends Controller
{

    public function __construct(){
        $this->middleware(['auth:sanctum', 'abilities:auth_token, admin_token']);
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $advertisements = Advertisement::all()->paginate(20);
        return response()->json($advertisements, 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $advertisement = new Advertisement();
        $advertisement->user_id = $request->user_id;
        $advertisement->title = $request->title;
        $advertisement->description = $request->description;
        $advertisement->price = $request->price;
        $advertisement->save();
        return response()->json([
            'message' => 'Anúncio criado com sucesso'
        ], 200);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $advertisement = Advertisement::findorfail($id);
        return response()->json($advertisement, 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Advertisement $advertisements)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Advertisement $advertisements)
    {
        if(auth()->user()->id !== $advertisements->user_id && !auth()->user()->tokenCan('admin_token')){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        }

        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Advertisement $advertisements)
    {
        //
    }
}
