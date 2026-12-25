<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\IndexBookRequest;
use App\Http\Requests\UpdateBookRequest;

class BookController extends Controller
{
    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = Book::create($request->validated())->load('category');

        return (new BookResource($book))
            ->response()
            ->setStatusCode(201);
    }

    public function index(IndexBookRequest $request)
    {
        $query = Book::with('category')->latest('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->validated('category_id'));
        }

        if ($request->filled('search')) {
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $request->validated('search'));
            $like = '%' . $term . '%';

            $query->where(function ($q) use ($like) {
                $q->whereRaw("books.title LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("books.author LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('category', function ($c) use ($like) {
                        $c->whereRaw("categories.name LIKE ? ESCAPE '!'", [$like]);
                    });
            });
        }

        return BookResource::collection($query->paginate(10));
    }

    public function show(Book $book): BookResource
    {
        return new BookResource($book->load('category'));
    }

    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $book->update($request->validated());

        return new BookResource($book->load('category'));
    }
}
