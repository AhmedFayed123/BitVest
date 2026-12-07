<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SpotTradeService
{
    /**
     * Execute a demo spot trade using eight-decimal fixed precision.
     * The quote price comes from the market provider; balances and persisted arithmetic stay decimal strings.
     */
    public function execute(int $userId, string $side, string $currency, string $amount, string $price): array
    {
        if (!in_array($side, ['buy', 'sell'], true)) {
            throw new InvalidArgumentException('Unsupported trade type.');
        }
        $currency = strtoupper(trim($currency));
        if (!preg_match('/^[A-Z0-9]{2,12}$/', $currency) || $currency === 'USDT') {
            throw new InvalidArgumentException('Unsupported currency.');
        }

        $amount = bcadd($amount, '0', 8);
        $price = bcadd($price, '0', 8);
        if (bccomp($amount, '0.00010000', 8) < 0 || bccomp($price, '0', 8) <= 0) {
            throw new InvalidArgumentException('Amount and price must be greater than zero.');
        }

        $quoteAmount = bcmul($amount, $price, 8);
        if (bccomp($quoteAmount, '0', 8) <= 0) {
            throw new InvalidArgumentException('Trade value is below supported precision.');
        }

        $completed = DB::transaction(function () use ($userId, $side, $currency, $amount, $price, $quoteAmount): bool {
            Wallet::firstOrCreate(
                ['user_id' => $userId, 'currency' => 'USDT'],
                ['balance' => '0.00000000']
            );
            $quoteWallet = Wallet::where('user_id', $userId)
                ->where('currency', 'USDT')
                ->lockForUpdate()
                ->firstOrFail();

            if ($side === 'buy') {
                if (bccomp((string) $quoteWallet->balance, $quoteAmount, 8) < 0) {
                    return false;
                }

                Wallet::firstOrCreate(
                    ['user_id' => $userId, 'currency' => $currency],
                    ['balance' => '0.00000000']
                );
                $assetWallet = Wallet::where('user_id', $userId)->where('currency', $currency)->lockForUpdate()->firstOrFail();
                $quoteWallet->balance = bcsub((string) $quoteWallet->balance, $quoteAmount, 8);
                $assetWallet->balance = bcadd((string) $assetWallet->balance, $amount, 8);
                $sourceWallet = $quoteWallet;
            } else {
                $assetWallet = Wallet::where('user_id', $userId)->where('currency', $currency)->lockForUpdate()->first();
                if (!$assetWallet || bccomp((string) $assetWallet->balance, $amount, 8) < 0) {
                    return false;
                }

                $assetWallet->balance = bcsub((string) $assetWallet->balance, $amount, 8);
                $quoteWallet->balance = bcadd((string) $quoteWallet->balance, $quoteAmount, 8);
                $sourceWallet = $assetWallet;
            }

            $quoteWallet->save();
            $assetWallet->save();

            Transaction::create([
                'wallet_id' => $sourceWallet->id,
                'transaction_type' => $side,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'completed',
                'unit_price' => $price,
                'quote_amount' => $quoteAmount,
                'quote_currency' => 'USDT',
                'fee_amount' => '0.00000000',
            ]);

            return true;
        }, 3);

        if (!$completed) {
            return ['success' => false, 'message' => 'Insufficient balance.'];
        }

        return [
            'success' => true,
            'message' => $side === 'buy' ? 'Purchase successful' : 'Sell successful',
            'data' => [
                'currency' => $currency,
                'amount' => $amount,
                'price' => $price,
                'total_cost' => $quoteAmount,
                'quote_currency' => 'USDT',
            ],
        ];
    }
}
