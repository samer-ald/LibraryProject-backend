<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OwnerMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'owner'])
            ->get('/api/_owner-only', fn() => response()->json(['ok' => true]));
    }

    public function test_owner_can_access_owner_route(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['role' => 'owner'])->save();
        Sanctum::actingAs($owner);

        $this->getJson('/api/_owner-only')->assertOk();
    }

    public function test_borrower_gets_403_on_owner_route(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/_owner-only')->assertForbidden();
    }

    public function test_guest_gets_401_on_owner_route(): void
    {
        $this->getJson('/api/_owner-only')->assertUnauthorized();
    }
}
