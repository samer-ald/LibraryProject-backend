<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LocalizedMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_error_is_arabic_by_default(): void
    {
        $this->postJson('/api/login', ['phone' => '0999999999', 'password' => 'x'], ['Accept-Language' => ''])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'رقم الهاتف أو كلمة المرور غير صحيحة.');
    }

    public function test_login_error_is_english_when_requested(): void
    {
        $this->postJson('/api/login', ['phone' => '0999999999', 'password' => 'x'], ['Accept-Language' => 'en'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid phone or password.');
    }

    public function test_unauthenticated_message_is_translated(): void
    {
        $this->getJson('/api/books', ['Accept-Language' => 'en'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');

        $this->getJson('/api/books', ['Accept-Language' => 'ar'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'يجب تسجيل الدخول أولاً.');
    }

    public function test_forbidden_message_is_translated(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/categories', ['name' => 'X'], ['Accept-Language' => 'en'])
            ->assertForbidden()
            ->assertJsonPath('message', 'You are not allowed to do this action.');
    }
    public function test_validation_errors_are_arabic(): void
    {
        $this->postJson('/api/register', [], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'حقل الاسم مطلوب.')
            ->assertJsonPath('errors.phone.0', 'حقل رقم الهاتف مطلوب.');
    }

    public function test_validation_errors_are_english_when_requested(): void
    {
        $this->postJson('/api/register', [], ['Accept-Language' => 'en'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'The name field is required.');
    }
}
