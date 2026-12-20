<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')
            ->get('/api/_locale', fn() => response()->json(['locale' => app()->getLocale()]));
    }

    public function test_defaults_to_arabic_without_header(): void
    {
        $this->getJson('/api/_locale', ['Accept-Language' => ''])
            ->assertOk()
            ->assertJsonPath('locale', 'ar')
            ->assertHeader('Content-Language', 'ar');
    }

    public function test_uses_english_when_requested(): void
    {
        $this->getJson('/api/_locale', ['Accept-Language' => 'en'])
            ->assertJsonPath('locale', 'en')
            ->assertHeader('Content-Language', 'en');
    }

    public function test_uses_arabic_when_requested(): void
    {
        $this->getJson('/api/_locale', ['Accept-Language' => 'ar'])
            ->assertJsonPath('locale', 'ar');
    }

    public function test_unsupported_language_falls_back_to_arabic(): void
    {
        $this->getJson('/api/_locale', ['Accept-Language' => 'fr'])
            ->assertJsonPath('locale', 'ar');
    }
}
