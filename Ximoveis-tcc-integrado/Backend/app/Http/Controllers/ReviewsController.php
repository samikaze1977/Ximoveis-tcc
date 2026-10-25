<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewsStoreRequest;
use App\Http\Requests\ReviewsUpdateRequest;
use App\Models\Review;
use Illuminate\Routing\Controller;

class ReviewsController extends Controller
{
    public function index()
    {
        return response()->json(Review::paginate(20), 200);
    }

    public function store(ReviewsStoreRequest $request)
    {
        $review = Review::create($request->validated());

        return response()->json($review, 201);
    }

    public function show(string $id)
    {
        return response()->json(Review::findOrFail($id), 200);
    }

    public function update(ReviewsUpdateRequest $request, string $id)
    {
        $review = Review::findOrFail($id);
        $review->update($request->validated());

        return response()->json($review, 200);
    }

    public function destroy(string $id)
    {
        $review = Review::findOrFail($id);
        $review->delete();

        return response()->json(['message' => 'Avaliação deletada com sucesso'], 200);
    }
}
