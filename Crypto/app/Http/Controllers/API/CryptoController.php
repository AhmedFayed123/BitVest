<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Favourite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BinanceService;
use App\Services\CoinGeckoService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CryptoController extends Controller
{



    public function buyCrypto(Request $request, CoinGeckoService $coinGeckoService, \App\Services\SpotTradeService $spotTradeService)
    {
        return $this->executeSpotTrade($request, $coinGeckoService, $spotTradeService, 'buy');
    }

    public function sellCrypto(Request $request, CoinGeckoService $coinGeckoService, \App\Services\SpotTradeService $spotTradeService)
    {
        return $this->executeSpotTrade($request, $coinGeckoService, $spotTradeService, 'sell');
    }

    private function executeSpotTrade(Request $request, CoinGeckoService $coinGeckoService, \App\Services\SpotTradeService $spotTradeService, string $side)
    {
        $validated = $request->validate([
            'currency' => 'required|string|max:12',
            'amount' => 'required|numeric|decimal:0,8|min:0.0001',
        ]);

        try {
            $coinData = $coinGeckoService->getSingleCoinData(strtolower($validated['currency']));
            if ($coinData instanceof \Illuminate\Http\JsonResponse) {
                $coinData = $coinData->getData(true);
            }

            $price = is_array($coinData) ? ($coinData['current_price'] ?? null) : null;
            if (!is_numeric($price)) {
                return response()->json(['success' => false, 'message' => 'Market price is currently unavailable.'], 503);
            }
            $price = number_format((float) $price, 8, '.', '');
            if (bccomp($price, '0', 8) <= 0) {
                return response()->json(['success' => false, 'message' => 'Market price is currently unavailable.'], 503);
            }

            $result = $spotTradeService->execute(
                (int) Auth::id(),
                $side,
                $validated['currency'],
                (string) $validated['amount'],
                (string) $price,
            );

            return response()->json($result, $result['success'] ? 200 : 400);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        } catch (\Throwable $exception) {
            Log::warning('Spot trade failed.', ['user_id' => Auth::id(), 'side' => $side]);
            return response()->json(['success' => false, 'message' => 'Transaction failed. Please retry.'], 500);
        }
    }
    public function balance(User $user)
    {
        abort_unless((int) Auth::id() === (int) $user->id, 403);

        $balance = Wallet::where('user_id', $user->id)->where('currency', 'USDT')->first();

        return response()->json([
            "message" => 'success',
            "data" => $balance,
        ]);
    }

    public function walltes(User $user, CoinGeckoService $coinGeckoService)
    {
        abort_unless((int) Auth::id() === (int) $user->id, 403);

        // Get all wallet entries for the user
        $wallets = Wallet::where('user_id', $user->id)->get();

        if ($wallets->isEmpty()) {
            return response()->json([
                'message' => 'No favourite coins found.',
                'data' => [],
            ], 200);
        }

        // Fetch all coins data from the service
        $allCoins = $coinGeckoService->getAllCoinsData();

        // Filter and map the coins with balance
        $filteredCoins = $wallets->map(function ($wallet) use ($allCoins) {
            $coin = $allCoins->firstWhere('id', $wallet->currency);

            if ($coin) {
                $coin['balance'] = $wallet->balance;
                return $coin;
            }

            return null;
        })->filter()->values(); // Remove nulls and reindex

        $numberOfCoins = $filteredCoins->count();

        return response()->json([
            'message' => 'Success',
            'data' => [
                'coins of the user' => $filteredCoins,
                'number of coins the user purchased' => $numberOfCoins
            ],
        ], 200);
    }


    public function userCoins(Request $request)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer', // use 'integer' instead of 'number'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();

        if ((int) $validated['user_id'] !== (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        // Fetch wallet data
        $wallet = Wallet::where('user_id', $validated['user_id'])
            ->where('currency', '!=', 'USDT')
            ->get();

        if (!$wallet) {
            return response()->json([
                'success' => false,
                'message' => 'Wallet not found for this user'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Wallet data retrieved successfully',
            'data' => $wallet
        ]);
    }

    public function userTransactions(Request $request)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();

        if ((int) $validated['user_id'] !== (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        // Fetch all wallets for the user
        $wallets = Wallet::where('user_id', $validated['user_id'])->get();

        if ($wallets->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No wallets found for this user'
            ], 404);
        }

        // Fetch all transactions related to the user's wallets
        $transactions = Transaction::whereIn('wallet_id', $wallets->pluck('id'))->get();

        return response()->json([
            'success' => true,
            'message' => 'Transactions retrieved successfully',
            'data' => $transactions

        ]);
    }

public function liveWallet(Request $request, CoinGeckoService $coinGeckoService, User $user)
{
    abort_unless((int) Auth::id() === (int) $user->id, 403);

    // Get all user wallets
    $wallets = Wallet::where('user_id', $user->id)->get();

    if ($wallets->isEmpty()) {
        return response()->json([
            'message' => 'No coins found in wallet.',
            'data' => [],
        ], 200);
    }

    // Get USDT wallet
    $usdtWallet = $wallets->firstWhere('currency', 'tether') ?? $wallets->firstWhere('currency', 'USDT');
    $usdtBalance = $usdtWallet ? $usdtWallet->balance : 0;

    // Extract coin IDs
    $coinIds = $wallets->pluck('currency')->toArray();

    // Get live prices from CoinGecko
    $livePrices = $coinGeckoService->getLivePrices($coinIds);

    // Map wallet data
    $walletData = $wallets->map(function ($wallet) use ($livePrices) {
        $coinId = $wallet->currency;

        if (!isset($livePrices[$coinId])) {
            return null;
        }

        $priceData = $livePrices[$coinId];
        $currentPrice = $priceData['usd'];
        $priceChange24h = $priceData['usd_24h_change'];

        $balance = $wallet->balance;
        $avgBuyPrice = $wallet->avg_buy_price ?? 0;

        $currentValue = $balance * $currentPrice;
        $initialValue = $balance * $avgBuyPrice;
        $profitLoss = $currentValue - $initialValue;

        return [
            'coin' => $coinId,
            'balance' => $balance,
            'current_price' => $currentPrice,
            'value_usd' => round($currentValue, 2),
            '24h_change_percent' => round($priceChange24h, 2),
            'profit_loss_usd' => round($profitLoss, 2),
        ];
    })->filter()->values();

    // If USDT exists, push it
    if ($usdtWallet) {
        $walletData->push([
            'coin' => 'tether',
            'balance' => $usdtBalance,
            'current_price' => 1.00,
            'value_usd' => round($usdtBalance, 2),
            '24h_change_percent' => 0,
            'profit_loss_usd' => 0,
        ]);
    }

    $totalBalance = $walletData->sum('value_usd');
    $totalProfitLoss = $walletData->sum('profit_loss_usd');
    $totalProfitLossPercentage = ($totalBalance > 0)
        ? ($totalProfitLoss > 0 ? round(($totalProfitLoss / $totalBalance) * 100, 2) : 0)
        : 0;

    return response()->json([
        'message' => 'Live wallet summary',
        'data' => [
            'wallets' => $walletData,
            'total_balance_usd' => round($totalBalance, 2),
            'total_profit_loss_usd' => round($totalProfitLoss, 2),
            'total_profit_loss_percentage' => $totalProfitLossPercentage,
            'usdt_wallet_balance' => round($usdtBalance, 2), // <- added field
        ]
    ]);
}

}
