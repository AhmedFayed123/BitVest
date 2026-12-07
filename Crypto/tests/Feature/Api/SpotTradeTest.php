<?php

namespace Tests\Feature\Api;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\SpotTradeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpotTradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_buy_uses_fixed_precision_and_records_the_trade_quote(): void
    {
        $user = User::factory()->create();
        $quoteWallet = Wallet::create(['user_id' => $user->id, 'currency' => 'USDT', 'balance' => '100.00000000']);

        $result = app(SpotTradeService::class)->execute($user->id, 'buy', 'BTC', '0.00123456', '12345.67890123');

        $this->assertTrue($result['success']);
        $this->assertSame('84.75851866', $quoteWallet->fresh()->balance);
        $this->assertSame('0.00123456', Wallet::where('user_id', $user->id)->where('currency', 'BTC')->value('balance'));

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $quoteWallet->id,
            'transaction_type' => 'buy',
            'amount' => '0.00123456',
            'unit_price' => '12345.67890123',
            'quote_amount' => '15.24148134',
            'quote_currency' => 'USDT',
            'status' => 'completed',
        ]);
    }

    public function test_insufficient_buy_balance_does_not_create_a_transaction(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'currency' => 'USDT', 'balance' => '1.00000000']);

        $result = app(SpotTradeService::class)->execute($user->id, 'buy', 'BTC', '1', '100');

        $this->assertFalse($result['success']);
        $this->assertSame(0, Transaction::count());
        $this->assertDatabaseMissing('wallets', ['user_id' => $user->id, 'currency' => 'BTC']);
    }
}
