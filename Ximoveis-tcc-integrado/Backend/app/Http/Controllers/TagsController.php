<?php

namespace App\Http\Controllers;

use App\Http\Requests\TagsStoreRequest;
use App\Http\Requests\TagsUpdateRequest;
use App\Models\Tag;
use Illuminate\Routing\Controller;

class TagsController extends Controller
{
    public function index()
    {
        return response()->json(Tag::paginate(20), 200);
    }

    public function store(TagsStoreRequest $request)
    {
        $tag = Tag::create($request->validated());

        return response()->json($tag, 201);
    }

    public function show(string $id)
    {
        return response()->json(Tag::findOrFail($id), 200);
    }

    public function update(TagsUpdateRequest $request, string $id)
    {
        $tag = Tag::findOrFail($id);
        $tag->update($request->validated());

        return response()->json($tag, 200);
    }

    public function destroy(string $id)
    {
        $tag = Tag::findOrFail($id);
        $tag->delete();

        return response()->json(['message' => 'Tag deletada com sucesso'], 200);
    }
}
