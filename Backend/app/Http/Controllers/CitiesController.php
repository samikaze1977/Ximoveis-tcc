<?php

namespace App\Http\Controllers;

use App\Http\Requests\CitiesStoreRequest;
use App\Http\Requests\CitiesUpdateRequest;
use App\Models\City;
use Illuminate\Routing\Controller;

class CitiesController extends Controller
{
    public function index()
    {
        return response()->json(City::paginate(20), 200);
    }

    public function store(CitiesStoreRequest $request)
    {
        $city = City::create($request->validated());

        return response()->json($city, 201);
    }

    public function show(string $id)
    {
        return response()->json(City::findOrFail($id), 200);
    }

    public function update(CitiesUpdateRequest $request, string $id)
    {
        $city = City::findOrFail($id);
        $city->update($request->validated());

        return response()->json($city, 200);
    }

    public function destroy(string $id)
    {
        $city = City::findOrFail($id);
        $city->delete();

        return response()->json(['message' => 'Cidade deletada com sucesso'], 200);
    }
}
