<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $books = $request->user()->favorites()->with('category')->latest('favorites.id')->get();

        return BookResource::collection($books);
    }

    public function store(Request $request, Book $book): JsonResponse
    {
        $request->user()->favorites()->syncWithoutDetaching([$book->id]);

        return response()->json(['message' => __('messages.favorite_added')], 201);
    }

    public function destroy(Request $request, Book $book): JsonResponse
    {
        $request->user()->favorites()->detach($book->id);

        return response()->json(['message' => __('messages.favorite_removed')]);
    }
}
