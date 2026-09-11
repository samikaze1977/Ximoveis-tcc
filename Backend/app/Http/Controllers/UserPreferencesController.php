<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserPreferencesStoreRequest;
use App\Http\Requests\UserPreferencesUpdateRequest;
use App\Models\User_preference;
use Illuminate\Routing\Controller;

class UserPreferencesController extends Controller
{
    public function index()
    {
        return response()->json(User_preference::paginate(20), 200);
    }

    public function store(UserPreferencesStoreRequest $request)
    {
        $preference = User_preference::create($request->validated());

        return response()->json($preference, 201);
    }

    public function show(string $id)
    {
        return response()->json(User_preference::findOrFail($id), 200);
    }

    public function update(UserPreferencesUpdateRequest $request, string $id)
    {
        $preference = User_preference::findOrFail($id);
        $preference->update($request->validated());

        return response()->json($preference, 200);
    }

    public function destroy(string $id)
    {
        $preference = User_preference::findOrFail($id);
        $preference->delete();

        return response()->json(['message' => 'Preferência deletada com sucesso'], 200);
    }
}
