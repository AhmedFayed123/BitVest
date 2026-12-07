<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_and_banking_routes_require_authentication(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
        $this->getJson('/api/bank-accounts/1')->assertUnauthorized();
    }

    public function test_user_resource_only_lists_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/users');

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $user->id)
            ->assertJsonMissingPath('0.password')
            ->assertJsonMissingPath('0.otp_expires_at')
            ->assertJsonMissingPath('0.password_change_verified_at');
    }

    public function test_user_resource_cannot_read_or_update_another_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create(['name' => 'Original Name']);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/users/{$other->id}")
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/users/{$other->id}", ['name' => 'Changed Name'])
            ->assertForbidden();

        $this->assertSame('Original Name', $other->fresh()->name);
    }

    public function test_authenticated_user_cannot_read_another_users_private_resources(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user, 'sanctum');

        $this->getJson("/api/users/{$other->id}/profile")->assertForbidden();
        $this->getJson("/api/users/{$other->id}/balance")->assertForbidden();
        $this->getJson("/api/users/{$other->id}/wallets")->assertForbidden();
        $this->getJson("/api/users/{$other->id}/live-wallet")->assertForbidden();
        $this->getJson("/api/users/{$other->id}/favourites")->assertForbidden();
        $this->getJson("/api/bank-accounts/{$other->id}")->assertForbidden();
        $this->postJson('/api/user-transaction', ['user_id' => $other->id])->assertForbidden();
    }
}
