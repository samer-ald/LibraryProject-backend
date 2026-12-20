<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $owner = User::factory()->create();
        $owner->forceFill(['role' => 'owner'])->save();

        return $owner;
    }

    public function test_owner_can_create_category(): void
    {
        Sanctum::actingAs($this->owner());

        $this->postJson('/api/categories', ['name' => 'Novels'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Novels');

        $this->assertDatabaseHas('categories', ['name' => 'Novels']);
    }

    public function test_borrower_cannot_create_category(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/categories', ['name' => 'Novels'])->assertForbidden();

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_guest_cannot_create_category(): void
    {
        $this->postJson('/api/categories', ['name' => 'Novels'])->assertUnauthorized();
    }

    public function test_category_name_is_required_and_unique(): void
    {
        Sanctum::actingAs($this->owner());
        Category::factory()->create(['name' => 'Novels']);

        $this->postJson('/api/categories', [])->assertUnprocessable();
        $this->postJson('/api/categories', ['name' => 'Novels'])->assertUnprocessable();
    }

    public function test_authenticated_user_can_list_categories(): void
    {
        Category::factory()->count(3)->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_guest_cannot_list_categories(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
    }
}
