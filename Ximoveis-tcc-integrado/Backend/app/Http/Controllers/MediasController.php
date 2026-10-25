<?php

namespace App\Http\Controllers;

use App\Http\Requests\MediasStoreRequest;
use App\Http\Requests\MediasUpdateRequest;
use App\Models\Media;
use Illuminate\Routing\Controller;

class MediasController extends Controller
{
    public function index()
    {
        return response()->json(Media::paginate(20), 200);
    }

    public function store(MediasStoreRequest $request)
    {
        $media = Media::create($request->validated());

        return response()->json($media, 201);
    }

    public function show(string $id)
    {
        return response()->json(Media::findOrFail($id), 200);
    }

    public function update(MediasUpdateRequest $request, string $id)
    {
        $media = Media::findOrFail($id);
        $media->update($request->validated());

        return response()->json($media, 200);
    }

    public function destroy(string $id)
    {
        $media = Media::findOrFail($id);
        $media->delete();

        return response()->json(['message' => 'Mídia deletada com sucesso'], 200);
    }
}
