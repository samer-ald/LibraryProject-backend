<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_saves_the_request_language(): void
    {
        $user = User::factory()->create(['phone' => '0912345678', 'password' => 'secret123']);
        $credentials = ['phone' => '0912345678', 'password' => 'secret123'];

        $this->postJson('/api/login', $credentials, ['Accept-Language' => 'en'])->assertOk();
        $this->assertSame('en', $user->fresh()->locale);

        $this->postJson('/api/login', $credentials, ['Accept-Language' => 'ar'])->assertOk();
        $this->assertSame('ar', $user->fresh()->locale);
    }

    public function test_otp_verification_saves_the_request_language(): void
    {
        config(['otp.debug' => true]);
        $code = $this->postJson('/api/register', [
            'name' => 'Ali',
            'phone' => '0912345678',
            'password' => 'secret123',
        ])->json('debug_code');

        $this->postJson('/api/otp/verify', ['phone' => '0912345678', 'code' => $code], ['Accept-Language' => 'en'])
            ->assertOk();

        $this->assertSame('en', User::where('phone', '0912345678')->first()->locale);
    }

    public function test_user_can_change_the_language(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/locale', ['locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.locale', 'en');
    }

    public function test_unsupported_language_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/locale', ['locale' => 'fr'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('locale');
    }

    public function test_guest_cannot_change_the_language(): void
    {
        $this->putJson('/api/locale', ['locale' => 'en'])->assertUnauthorized();
    }
}
