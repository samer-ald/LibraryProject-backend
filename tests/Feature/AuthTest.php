<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $payload = [
        'name' => 'Ali',
        'phone' => '0912345678',
        'password' => 'secret123',
    ];

    public function test_user_can_register_as_borrower(): void
    {
        $response = $this->postJson('/api/register', $this->payload);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'borrower')
            ->assertJsonStructure(['user' => ['id', 'name', 'phone', 'role'], 'token']);

        $this->assertDatabaseHas('users', ['phone' => '0912345678', 'role' => 'borrower']);
    }

    public function test_role_cannot_be_injected_on_register(): void
    {
        $this->postJson('/api/register', $this->payload + ['role' => 'owner'])
            ->assertCreated()
            ->assertJsonPath('user.role', 'borrower');

        $this->assertDatabaseHas('users', ['phone' => '0912345678', 'role' => 'borrower']);
    }

    public function test_register_rejects_invalid_phone(): void
    {
        $this->postJson('/api/register', array_merge($this->payload, ['phone' => '123']))
            ->assertUnprocessable();
    }

    public function test_register_rejects_duplicate_phone(): void
    {
        $this->postJson('/api/register', $this->payload)->assertCreated();

        $this->postJson('/api/register', $this->payload)->assertUnprocessable();
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        User::factory()->create(['phone' => '0912345678', 'password' => 'secret123']);

        $this->postJson('/api/login', ['phone' => '0912345678', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonStructure(['user', 'token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['phone' => '0912345678', 'password' => 'secret123']);

        $this->postJson('/api/login', ['phone' => '0912345678', 'password' => 'wrong-pass'])
            ->assertUnauthorized();
    }

    public function test_login_fails_with_unknown_phone_and_same_message(): void
    {
        $this->postJson('/api/login', ['phone' => '0999999999', 'password' => 'whatever'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid phone or password.');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $token = $this->postJson('/api/register', $this->payload)->json('token');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_requires_authentication(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_login_saves_the_fcm_token(): void
    {
        $user = User::factory()->create(['phone' => '0912345678', 'password' => 'secret123']);

        $this->postJson('/api/login', ['phone' => '0912345678', 'password' => 'secret123', 'fcm_token' => 'device-token-1'])
            ->assertOk()
            ->assertJsonMissingPath('user.fcm_token');

        $this->assertSame('device-token-1', $user->fresh()->fcm_token);
    }

    public function test_register_saves_the_fcm_token(): void
    {
        $this->postJson('/api/register', $this->payload + ['fcm_token' => 'device-token-2'])->assertCreated();

        $this->assertDatabaseHas('users', ['phone' => '0912345678', 'fcm_token' => 'device-token-2']);
    }

    public function test_a_device_token_moves_to_the_latest_account_that_logs_in(): void
    {
        $first = User::factory()->create(['phone' => '0911111112', 'password' => 'secret123']);
        $second = User::factory()->create(['phone' => '0911111113', 'password' => 'secret123']);

        $this->postJson('/api/login', ['phone' => '0911111112', 'password' => 'secret123', 'fcm_token' => 'shared-device']);
        $this->postJson('/api/login', ['phone' => '0911111113', 'password' => 'secret123', 'fcm_token' => 'shared-device']);

        $this->assertNull($first->fresh()->fcm_token);
        $this->assertSame('shared-device', $second->fresh()->fcm_token);
    }

    public function test_logout_clears_the_fcm_token(): void
    {
        $user = User::factory()->create(['phone' => '0912345678', 'password' => 'secret123']);
        $token = $this->postJson('/api/login', ['phone' => '0912345678', 'password' => 'secret123', 'fcm_token' => 'device-token-3'])->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertNull($user->fresh()->fcm_token);
    }
}
