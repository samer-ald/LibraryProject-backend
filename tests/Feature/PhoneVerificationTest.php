<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_users_are_verified_by_default(): void
    {
        $this->assertTrue(User::factory()->create()->hasVerifiedPhone());
    }

    public function test_unverified_state_and_marking_as_verified(): void
    {
        $user = User::factory()->unverified()->create();
        $this->assertFalse($user->hasVerifiedPhone());

        $user->markPhoneAsVerified();

        $this->assertTrue($user->fresh()->hasVerifiedPhone());
    }

    public function test_seeded_accounts_are_verified(): void
    {
        $this->seed();

        $this->assertTrue(User::where('phone', '0900000001')->first()->hasVerifiedPhone());
        $this->assertTrue(User::where('phone', '0900000002')->first()->hasVerifiedPhone());
    }

    public function test_phone_verified_at_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'A', 'phone' => '0911111119', 'password' => 'secret123', 'phone_verified_at' => now()]);

        $this->assertFalse($user->fresh()->hasVerifiedPhone());
    }
}
