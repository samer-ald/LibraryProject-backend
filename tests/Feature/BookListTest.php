<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_lists_books_with_category(): void
    {
        Book::factory()->count(3)->create();

        $this->getJson('/api/books')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'title', 'author', 'quantity', 'price', 'category']]]);
    }

    public function test_books_are_paginated(): void
    {
        Book::factory()->count(15)->create();

        $this->getJson('/api/books')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 15);

        $this->getJson('/api/books?page=2')->assertJsonCount(5, 'data');
    }

    public function test_filters_by_category(): void
    {
        $novels = Category::factory()->create(['name' => 'Novels']);
        $science = Category::factory()->create(['name' => 'Science']);
        Book::factory()->count(2)->create(['category_id' => $novels->id]);
        Book::factory()->count(3)->create(['category_id' => $science->id]);

        $this->getJson('/api/books?category_id=' . $novels->id)
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_invalid_category_filter_is_rejected(): void
    {
        $this->getJson('/api/books?category_id=9999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_searches_by_title(): void
    {
        Book::factory()->create(['title' => 'Cosmos']);
        Book::factory()->create(['title' => 'Sapiens']);

        $this->getJson('/api/books?search=cosm')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Cosmos');
    }

    public function test_searches_by_category_name(): void
    {
        $history = Category::factory()->create(['name' => 'History']);
        Book::factory()->create(['title' => 'Sapiens', 'category_id' => $history->id]);
        Book::factory()->create(['title' => 'Cosmos']);

        $this->getJson('/api/books?search=Hist')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Sapiens');
    }

    public function test_search_wildcards_are_treated_as_plain_text(): void
    {
        Book::factory()->create(['title' => '100% Real']);
        Book::factory()->create(['title' => 'Cosmos']);

        $this->getJson('/api/books?search=%25')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', '100% Real');
    }

    public function test_search_with_no_match_returns_empty_list(): void
    {
        Book::factory()->count(2)->create();

        $this->getJson('/api/books?search=zzzzzz')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_shows_one_book_with_details(): void
    {
        $book = Book::factory()->create(['title' => 'Cosmos', 'quantity' => 4]);

        $this->getJson('/api/books/' . $book->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'Cosmos')
            ->assertJsonPath('data.quantity', 4)
            ->assertJsonPath('data.category.id', $book->category_id);
    }

    public function test_missing_book_returns_404(): void
    {
        $this->getJson('/api/books/9999')->assertNotFound();
    }

    public function test_searches_by_author(): void
    {
        Book::factory()->create(['title' => 'A', 'author' => 'Carl Sagan']);
        Book::factory()->create(['title' => 'B', 'author' => 'Someone Else']);

        $this->getJson('/api/books?search=sagan')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
