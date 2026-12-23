<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    public function test_user_sees_only_own_notifications(): void
    {
        $owner = $this->owner();
        $other = $this->owner();
        $owner->notify(new NewOrderNotification(1, 'Sara'));
        $other->notify(new NewOrderNotification(2, 'Omar'));

        Sanctum::actingAs($owner);

        $this->getJson('/api/notifications', ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'new_order')
            ->assertJsonPath('data.0.message', 'Sara placed a new order (#1).')
            ->assertJsonPath('data.0.read_at', null);
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $owner = $this->owner();
        $owner->notify(new NewOrderNotification(1, 'Sara'));
        $notification = $owner->notifications()->first();

        Sanctum::actingAs($owner);

        $this->patchJson("/api/notifications/{$notification->id}/read")
            ->assertOk();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_mark_someone_elses_notification(): void
    {
        $owner = $this->owner();
        $other = $this->owner();
        $other->notify(new NewOrderNotification(1, 'Sara'));
        $notification = $other->notifications()->first();

        Sanctum::actingAs($owner);

        $this->patchJson("/api/notifications/{$notification->id}/read")
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_guest_cannot_list_notifications(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
    }

    public function test_guest_cannot_mark_as_read(): void
    {
        $this->patchJson('/api/notifications/'.fake()->uuid().'/read')->assertUnauthorized();
    }
}
