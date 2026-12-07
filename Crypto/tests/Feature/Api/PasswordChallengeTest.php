<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_registration_otp_cannot_verify_an_account(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
            'otp' => '123456',
            'otp_expires_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/verify-otp', [
            'email' => $user->email,
            'otp' => '123456',
        ])->assertBadRequest();

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertDatabaseMissing('wallets', ['user_id' => $user->id]);
    }

    public function test_set_password_requires_a_recent_verified_email_challenge(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->postJson('/api/set-password', [
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertForbidden();

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_reset_otp_must_be_current_and_reset_challenge_is_one_time(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'otp' => '654321',
            'otp_expires_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/verify-password-otp', [
            'email' => $user->email,
            'otp' => '654321',
        ])->assertBadRequest();

        $user->update(['otp_expires_at' => now()->addMinutes(5)]);

        $this->postJson('/api/verify-password-otp', [
            'email' => $user->email,
            'otp' => '654321',
        ])->assertOk();

        $payload = [
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ];

        $this->postJson('/api/reset-password', $payload)->assertOk();
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertNull($user->fresh()->password_change_verified_at);

        $this->postJson('/api/reset-password', $payload)->assertForbidden();
    }

    public function test_password_reset_is_rejected_without_an_otp_challenge(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->postJson('/api/reset-password', [
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertForbidden();

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
