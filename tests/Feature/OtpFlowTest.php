<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtpFlowTest extends TestCase
{
    use RefreshDatabase;

    private array $payload = [
        'name' => 'Ali',
        'phone' => '0912345678',
        'password' => 'secret123',
    ];

    private function registerAndGetCode(): string
    {
        config(['otp.debug' => true]);

        return $this->postJson('/api/register', $this->payload)->json('debug_code');
    }

    private function wrongCodeFor(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    public function test_debug_code_is_hidden_by_default(): void
    {
        config(['otp.debug' => false]);

        $this->postJson('/api/register', $this->payload)
            ->assertCreated()
            ->assertJsonMissingPath('debug_code');
    }

    public function test_full_flow_register_verify_and_use_the_token(): void
    {
        $code = $this->registerAndGetCode();

        $response = $this->postJson('/api/otp/verify', [
            'phone' => '0912345678',
            'code' => $code,
            'fcm_token' => 'device-token-9',
        ])->assertOk()->assertJsonStructure(['user' => ['id', 'phone', 'role'], 'token']);

        $user = User::where('phone', '0912345678')->first();
        $this->assertTrue($user->hasVerifiedPhone());
        $this->assertSame('device-token-9', $user->fcm_token);
        $this->assertDatabaseCount('otp_codes', 0);

        $this->withToken($response->json('token'))->getJson('/api/user')->assertOk();
    }

    public function test_wrong_code_is_rejected_and_the_user_stays_unverified(): void
    {
        $code = $this->registerAndGetCode();

        $this->postJson('/api/otp/verify', ['phone' => '0912345678', 'code' => $this->wrongCodeFor($code)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->assertFalse(User::where('phone', '0912345678')->first()->hasVerifiedPhone());
    }

    public function test_unknown_phone_gets_the_same_error(): void
    {
        $this->postJson('/api/otp/verify', ['phone' => '0999999999', 'code' => '123456'], ['Accept-Language' => 'en'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'The verification code is invalid or expired.');
    }

    public function test_code_must_be_six_digits(): void
    {
        $this->postJson('/api/otp/verify', ['phone' => '0912345678', 'code' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_code_is_blocked_after_five_wrong_attempts(): void
    {
        $code = $this->registerAndGetCode();
        $wrong = $this->wrongCodeFor($code);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/otp/verify', ['phone' => '0912345678', 'code' => $wrong])->assertUnprocessable();
        }

        $this->postJson('/api/otp/verify', ['phone' => '0912345678', 'code' => $code])->assertUnprocessable();
    }

    public function test_user_can_login_only_after_verifying(): void
    {
        $code = $this->registerAndGetCode();

        $this->postJson('/api/login', ['phone' => '0912345678', 'password' => 'secret123'])
            ->assertForbidden();

        $this->postJson('/api/otp/verify', ['phone' => '0912345678', 'code' => $code])->assertOk();

        $this->postJson('/api/login', ['phone' => '0912345678', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonStructure(['user', 'token']);
    }

    public function test_login_of_an_unverified_user_sends_a_new_code_after_a_minute(): void
    {
        $this->registerAndGetCode();

        $this->postJson('/api/login', ['phone' => '0912345678', 'password' => 'secret123'])
            ->assertForbidden()
            ->assertJsonMissingPath('debug_code');

        $this->travel(61)->seconds();

        $this->postJson('/api/login', ['phone' => '0912345678', 'password' => 'secret123'])
            ->assertForbidden()
            ->assertJsonStructure(['debug_code']);
    }

    public function test_resend_sends_a_new_code_but_only_once_per_minute(): void
    {
        $this->registerAndGetCode();

        $this->postJson('/api/otp/resend', ['phone' => '0912345678'])->assertStatus(429);

        $this->travel(61)->seconds();

        $this->postJson('/api/otp/resend', ['phone' => '0912345678'])
            ->assertOk()
            ->assertJsonStructure(['message', 'debug_code']);
    }

    public function test_resend_does_not_reveal_unknown_phones(): void
    {
        $this->postJson('/api/otp/resend', ['phone' => '0999999999'])->assertOk();

        $this->assertDatabaseCount('otp_codes', 0);

        $this->postJson('/api/otp/resend', ['phone' => '0999999999'])->assertStatus(429);
    }

    public function test_resend_sends_nothing_to_a_verified_user(): void
    {
        User::factory()->create(['phone' => '0912345678']);

        $this->postJson('/api/otp/resend', ['phone' => '0912345678'])->assertOk();

        $this->assertDatabaseCount('otp_codes', 0);
    }
}
