<?php

namespace Tests\Feature\Api;

use App\Models\P2P;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class P2PTradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_one_counterparty_can_accept_a_pending_ad(): void
    {
        $owner = User::factory()->create();
        $firstBuyer = User::factory()->create();
        $secondBuyer = User::factory()->create();
        $ad = $this->makeAd($owner);

        $this->actingAs($firstBuyer, 'sanctum')
            ->postJson("/api/p2p/start/{$ad->id}", ['amount' => '0.25000000'])
            ->assertOk();

        $this->actingAs($secondBuyer, 'sanctum')
            ->postJson("/api/p2p/start/{$ad->id}", ['amount' => '0.25000000'])
            ->assertStatus(409);

        $this->assertSame($firstBuyer->id, $ad->fresh()->counterparty_id);
        $this->assertSame('0.25000000', $ad->fresh()->taken_amount);
    }

    public function test_ad_owner_cannot_submit_counterparty_payment_proof_or_cancel_completed_ad(): void
    {
        $owner = User::factory()->create();
        $counterparty = User::factory()->create();
        $ad = $this->makeAd($owner, [
            'counterparty_id' => $counterparty->id,
            'taken_amount' => '0.25000000',
            'transfer_status' => 'in_progress',
            'started_at' => now(),
        ]);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/p2p/complete/{$ad->id}")
            ->assertForbidden();

        $ad->update(['transfer_status' => 'completed']);
        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/p2p/cancel/{$ad->id}")
            ->assertBadRequest();

        $this->assertSame('completed', $ad->fresh()->transfer_status);
    }

    public function test_owner_cannot_edit_or_delete_an_ad_while_a_trade_is_active(): void
    {
        $owner = User::factory()->create();
        $counterparty = User::factory()->create();
        $ad = $this->makeAd($owner, [
            'counterparty_id' => $counterparty->id,
            'taken_amount' => '0.25000000',
            'transfer_status' => 'in_progress',
            'started_at' => now(),
        ]);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/p2p/edit-sell-ad/{$ad->id}", ['amount' => '2.00000000'])
            ->assertNotFound();

        $this->deleteJson("/api/p2p/delete-sell-ad/{$ad->id}")->assertNotFound();
        $this->assertSame('1.00000000', $ad->fresh()->amount);
    }

    private function makeAd(User $owner, array $overrides = []): P2P
    {
        return P2P::create(array_merge([
            'user_id' => $owner->id,
            'trade_type' => 'sell',
            'currency' => 'BTC',
            'amount' => '1.00000000',
            'fiat_amount' => '100.00',
            'fiat_currency' => 'USD',
            'payment_method' => 'bank',
            'transfer_status' => 'pending',
        ], $overrides));
    }
}
