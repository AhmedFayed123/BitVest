<?php

namespace Tests\Feature\Api;

use App\Models\FutureWallet;
use App\Models\Position;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_futures_transfer_uses_the_authenticated_user_id(): void
    {
        $actor = User::factory()->create();
        $victim = User::factory()->create();
        $actorSpot = Wallet::create(['user_id' => $actor->id, 'currency' => 'BTC', 'balance' => '1.00000000']);
        $victimSpot = Wallet::create(['user_id' => $victim->id, 'currency' => 'BTC', 'balance' => '7.00000000']);

        $this->actingAs($actor, 'sanctum')->postJson('/api/futures/transfer', [
            'user_id' => $victim->id,
            'currency' => 'BTC',
            'amount' => '0.25000000',
        ])->assertOk();

        $this->assertSame('0.75000000', $actorSpot->fresh()->balance);
        $this->assertSame('7.00000000', $victimSpot->fresh()->balance);
        $this->assertDatabaseHas('future_wallets', [
            'user_id' => $actor->id,
            'currency' => 'BTC',
            'balance' => '0.25000000',
        ]);
        $this->assertDatabaseMissing('future_wallets', ['user_id' => $victim->id, 'currency' => 'BTC']);
    }

    public function test_position_pnl_endpoint_cannot_target_another_users_position(): void
    {
        $actor = User::factory()->create();
        $victim = User::factory()->create();
        $wallet = FutureWallet::create([
            'user_id' => $victim->id,
            'currency' => 'BTC',
            'balance' => '1.00000000',
            'margin' => '0.10000000',
        ]);
        $position = Position::create([
            'user_id' => $victim->id,
            'futures_wallet_id' => $wallet->id,
            'currency' => 'BTC',
            'direction' => 'long',
            'entry_price' => '50000.00000000',
            'size' => '0.00010000',
            'leverage' => '1.00',
            'margin' => '0.10000000',
        ]);

        $this->actingAs($actor, 'sanctum')
            ->postJson("/api/futures/positions/update-pnl/{$position->id}")
            ->assertNotFound();

        $this->assertTrue($position->fresh()->is_open);
    }
}
