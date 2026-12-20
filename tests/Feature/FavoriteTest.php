<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_add_a_book_to_favorites(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/favorites/' . $book->id)->assertCreated();

        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'book_id' => $book->id]);
    }

    public function test_adding_the_same_book_twice_does_not_duplicate(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/favorites/' . $book->id)->assertCreated();
        $this->postJson('/api/favorites/' . $book->id)->assertCreated();

        $this->assertDatabaseCount('favorites', 1);
    }

    public function test_user_can_list_own_favorites(): void
    {
        $user = User::factory()->create();
        $books = Book::factory()->count(2)->create();
        $user->favorites()->attach($books->pluck('id'));
        Sanctum::actingAs($user);

        $this->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_user_cannot_see_another_users_favorites(): void
    {
        $other = User::factory()->create();
        $other->favorites()->attach(Book::factory()->create()->id);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_user_can_remove_a_favorite(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $user->favorites()->attach($book->id);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/favorites/' . $book->id)->assertOk();

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_favoriting_a_missing_book_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/favorites/9999')->assertNotFound();
    }

    public function test_guest_cannot_use_favorites(): void
    {
        $this->getJson('/api/favorites')->assertUnauthorized();
        $this->postJson('/api/favorites/1')->assertUnauthorized();
        $this->deleteJson('/api/favorites/1')->assertUnauthorized();
    }
}
