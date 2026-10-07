<?php

namespace App\Http\Controllers;

use App\Http\Requests\MediasStoreRequest;
use App\Http\Requests\MediasUpdateRequest;
use App\Models\Media;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediasController extends Controller
{
    public function index()
    {
        return response()->json(Media::paginate(20), 200);
    }

    public function store(MediasStoreRequest $request)
    {
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $disk = Storage::disk('public');
            $path = $file->storeAs('advertisements/' . $request->input('advertisement_id'), Str::uuid() . '.' . $file->getClientOriginalExtension(), 'public');

            $media = Media::create([
                'advertisement_id' => $request->input('advertisement_id'),
                'media_type' => $request->input('media_type') ?? ($file->getMimeType() === 'video/mp4' ? 'Video' : 'Image'),
                'url' => \App\Services\AdvertisementService::normalizeStorageUrl($disk->url($path)),
                'order' => $request->input('order', 1),
            ]);

            return response()->json($media, 201);
        }

        $storedUrl = \App\Services\AdvertisementService::normalizeStorageUrl((string) $request->input('url', ''));

        if ($storedUrl === '') {
            return response()->json(['message' => 'A URL da mídia deve apontar para um arquivo salvo no storage da aplicação.'], 422);
        }

        $media = Media::create([
            'advertisement_id' => $request->input('advertisement_id'),
            'media_type' => $request->input('media_type', 'Image'),
            'url' => $storedUrl,
            'order' => $request->input('order', 1),
        ]);

        return response()->json($media, 201);
    }

    public function show(string $id)
    {
        return response()->json(Media::findOrFail($id), 200);
    }

    public function update(MediasUpdateRequest $request, string $id)
    {
        $media = Media::findOrFail($id);
        $payload = $request->validated();

        if (isset($payload['url'])) {
            $payload['url'] = \App\Services\AdvertisementService::normalizeStorageUrl((string) $payload['url']);

            if ($payload['url'] === '') {
                return response()->json(['message' => 'A URL da mídia deve apontar para um arquivo salvo no storage da aplicação.'], 422);
            }
        }

        $media->update($payload);

        return response()->json($media, 200);
    }

    public function destroy(string $id)
    {
        $media = Media::findOrFail($id);
        $media->delete();

        return response()->json(['message' => 'Mídia deletada com sucesso'], 200);
    }
}
