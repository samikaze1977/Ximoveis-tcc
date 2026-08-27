<?php

namespace App\Http\Controllers;

use App\Http\Requests\FavoriteStoreRequest;
use App\Models\Advertisement;
use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FavoritesController extends Controller
{

    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $favorites = Advertisement::where('created_by', auth()->user()->id)->paginate(30);

        return response()->json($favorites, 200);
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
    public function store(FavoriteStoreRequest $request)
    {
        $favorite = [
            'user_id' => auth()->user()->id,
            'advertisement_id' => $request->advertisement_id
        ];

        Favorite::create($favorite);

        return response()->json([
            'message' => 'Anúncio favoritado com sucesso'
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Favorite $favorites)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Favorite $favorites)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Favorite $favorites)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $favorite = Favorite::findOrFail($id);

        if(!$favorite->user_id == auth()->user()->id){
            return response()->json([
                'message' => 'Acesso negado'
            ], 403);
        } 

        $favorite->delete();

        return response()->json([
            'message' => 'Favorito deletado com sucesso'
        ], 200);

    }
}
