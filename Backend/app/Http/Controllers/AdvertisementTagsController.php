<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdvertisementTagsStoreRequest;
use App\Http\Requests\AdvertisementTagsUpdateRequest;
use App\Models\Advertisement_tag;
use Illuminate\Routing\Controller;

class AdvertisementTagsController extends Controller
{
    public function index()
    {
        return response()->json(Advertisement_tag::paginate(20), 200);
    }

    public function store(AdvertisementTagsStoreRequest $request)
    {
        $link = Advertisement_tag::create($request->validated());

        return response()->json($link, 201);
    }

    public function show(string $id)
    {
        return response()->json(Advertisement_tag::findOrFail($id), 200);
    }

    public function update(AdvertisementTagsUpdateRequest $request, string $id)
    {
        $link = Advertisement_tag::findOrFail($id);
        $link->update($request->validated());

        return response()->json($link, 200);
    }

    public function destroy(string $id)
    {
        $link = Advertisement_tag::findOrFail($id);
        $link->delete();

        return response()->json(['message' => 'Vínculo anúncio/tag deletado com sucesso'], 200);
    }
}
