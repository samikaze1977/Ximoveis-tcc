<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\Request;

class CitiesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //lista curta e pública: alimenta o select do formulário de anúncio
        $cities = City::orderBy('name')->get(['id', 'name', 'state', 'acronym']);

        return response()->json(['data' => $cities], 200);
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
        $data = $request->validate(['name' => 'required|string|max:100', 'state' => 'required|string|max:100', 'acronym' => 'required|string|size:2']);
        return response()->json(City::create($data), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return response()->json(City::findOrFail($id));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(City $citys)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $city = City::findOrFail($id);
        $city->update($request->validate(['name' => 'sometimes|string|max:100', 'state' => 'sometimes|string|max:100', 'acronym' => 'sometimes|string|size:2']));
        return response()->json($city);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $city = City::findOrFail($id);
        if ($city->advertisements()->exists()) return response()->json(['message' => 'A cidade possui anúncios.'], 409);
        $city->delete();
        return response()->json(['message' => 'Cidade deletada com sucesso']);
    }
}
