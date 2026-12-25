<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use App\Models\Book;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $owner = User::factory()->create();
        $owner->forceFill(['role' => 'owner'])->save();

        return $owner;
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'title' => 'Sapiens',
            'category_id' => Category::factory()->create()->id,
            'author' => 'Yuval Harari',
            'quantity' => 5,
            'price' => 22.5,
            'description' => 'A brief history of humankind.',
        ], $override);
    }

    public function test_owner_can_add_a_book(): void
    {
        Sanctum::actingAs($this->owner());

        $this->postJson('/api/books', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.title', 'Sapiens')
            ->assertJsonPath('data.category.id', fn($id) => is_int($id));

        $this->assertDatabaseHas('books', ['title' => 'Sapiens', 'quantity' => 5]);
    }

    public function test_borrower_cannot_add_a_book(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/books', $this->payload())->assertForbidden();

        $this->assertDatabaseCount('books', 0);
    }

    public function test_guest_cannot_add_a_book(): void
    {
        $this->postJson('/api/books', $this->payload())->assertUnauthorized();
    }

    public function test_required_fields_are_validated(): void
    {
        Sanctum::actingAs($this->owner());

        $this->postJson('/api/books', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'category_id', 'author', 'quantity', 'price']);
    }

    public function test_category_must_exist(): void
    {
        Sanctum::actingAs($this->owner());

        $this->postJson('/api/books', $this->payload(['category_id' => 9999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_quantity_and_price_cannot_be_negative(): void
    {
        Sanctum::actingAs($this->owner());

        $this->postJson('/api/books', $this->payload(['quantity' => -1, 'price' => -5]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity', 'price']);
    }

    public function test_description_is_optional(): void
    {
        Sanctum::actingAs($this->owner());

        $this->postJson('/api/books', $this->payload(['description' => null]))
            ->assertCreated();
    }
    public function test_guest_cannot_list_or_view_books(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/books')->assertUnauthorized();
    }

    public function test_owner_can_update_a_book(): void
    {
        $book = Book::factory()->create(['quantity' => 1]);
        Sanctum::actingAs($this->owner());

        $this->patchJson('/api/books/' . $book->id, ['quantity' => 9])
            ->assertOk()
            ->assertJsonPath('data.quantity', 9);

        $this->assertSame(9, $book->fresh()->quantity);
    }

    public function test_borrower_cannot_update_a_book(): void
    {
        $book = Book::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson('/api/books/' . $book->id, ['quantity' => 9])->assertForbidden();
    }
}
