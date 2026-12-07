<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Wallet;
use App\Services\CoinGeckoService;
use Illuminate\Http\Request;
use App\Models\FutureWallet;
use Illuminate\Support\Facades\DB;

class FutureWalletSimController extends Controller
{
    protected $coinGecko;

    public function __construct(CoinGeckoService $coinGecko)
    {
        $this->coinGecko = $coinGecko;
    }
    public function transferToFutures(Request $request)
    {
        $validated = $request->validate([
            'currency' => 'required|string',
            'amount' => 'required|numeric|decimal:0,8|min:0.0001',
        ]);

        $userId = auth()->id();
        $currency = strtoupper($validated['currency']);
        $amount = (string) $validated['amount'];

        $transferred = DB::transaction(function () use ($userId, $currency, $amount): bool {
            $spotWallet = Wallet::where('user_id', $userId)->where('currency', $currency)->lockForUpdate()->first();
            if (!$spotWallet || bccomp((string) $spotWallet->balance, $amount, 8) < 0) {
                return false;
            }

            FutureWallet::firstOrCreate(
                ['user_id' => $userId, 'currency' => $currency],
                ['balance' => '0.00000000', 'margin' => '0.00000000']
            );
            $futuresWallet = FutureWallet::where('user_id', $userId)->where('currency', $currency)->lockForUpdate()->firstOrFail();

            $spotWallet->balance = bcsub((string) $spotWallet->balance, $amount, 8);
            $futuresWallet->balance = bcadd((string) $futuresWallet->balance, $amount, 8);
            $spotWallet->save();
            $futuresWallet->save();

            return true;
        });

        if (!$transferred) {
            return response()->json(['message' => 'Insufficient spot balance'], 400);
        }

        return response()->json(['message' => 'Transfer successful']);
    }


    public function transferToSpot(Request $request)
    {
        $validated = $request->validate([
            'currency' => 'required|string',
            'amount' => 'required|numeric|decimal:0,8|min:0.0001',
        ]);

        $userId = auth()->id();
        $currency = strtoupper($validated['currency']);
        $amount = (string) $validated['amount'];

        $transferred = DB::transaction(function () use ($userId, $currency, $amount): bool {
            $futuresWallet = FutureWallet::where('user_id', $userId)->where('currency', $currency)->lockForUpdate()->first();
            if (!$futuresWallet || bccomp((string) $futuresWallet->balance, $amount, 8) < 0) {
                return false;
            }

            Wallet::firstOrCreate(
                ['user_id' => $userId, 'currency' => $currency],
                ['balance' => '0.00000000']
            );
            $spotWallet = Wallet::where('user_id', $userId)->where('currency', $currency)->lockForUpdate()->firstOrFail();

            $futuresWallet->balance = bcsub((string) $futuresWallet->balance, $amount, 8);
            $spotWallet->balance = bcadd((string) $spotWallet->balance, $amount, 8);
            $futuresWallet->save();
            $spotWallet->save();

            return true;
        });

        if (!$transferred) {
            return response()->json(['message' => 'Insufficient futures balance'], 400);
        }

        return response()->json(['message' => 'Transfer to spot successful']);
    }



    /**
     * Open a futures position.
     */
    public function openPosition(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'currency' => 'required|string',
            'size' => 'required|numeric|decimal:0,8|min:0.0001',
            'leverage' => 'required|numeric|decimal:0,2|min:1|max:100',
            'direction' => 'required|in:long,short',
        ]);

        $currency = strtoupper($validated['currency']);
        $allowedCoins = ['BTC', 'ETH', 'SOL', 'BNB', 'ADA', 'XRP'];

        if (!in_array($currency, $allowedCoins)) {
            return response()->json(['message' => 'This asset is not supported for futures trading'], 403);
        }

        $wallet = FutureWallet::where('user_id', $user->id)->where('currency', $currency)->first();
        if (!$wallet) {
            return response()->json(['message' => 'Futures wallet not found'], 404);
        }

        $price = $this->getCurrentPrice($currency);
        if (!$price) {
            return response()->json(['message' => 'Failed to fetch current price'], 500);
        }

        $size = (string) $validated['size'];
        $leverage = (string) $validated['leverage'];
        $direction = $validated['direction'];
        $marginRequired = bcdiv($size, $leverage, 8);

        $positionId = DB::transaction(function () use ($user, $currency, $wallet, $size, $leverage, $direction, $price, $marginRequired) {
            $lockedWallet = FutureWallet::whereKey($wallet->id)->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            if (bccomp((string) $lockedWallet->balance, $marginRequired, 8) < 0) {
                return null;
            }

            $lockedWallet->balance = bcsub((string) $lockedWallet->balance, $marginRequired, 8);
            $lockedWallet->margin = bcadd((string) $lockedWallet->margin, $marginRequired, 8);
            $lockedWallet->save();

            $position = Position::create([
                'user_id' => $user->id,
                'futures_wallet_id' => $lockedWallet->id,
                'currency' => $currency,
                'direction' => $direction,
                'entry_price' => (string) $price,
                'size' => $size,
                'leverage' => $leverage,
                'margin' => $marginRequired,
            ]);

            return $position->id;
        });

        if ($positionId === null) {
            return response()->json(['message' => 'Insufficient margin'], 400);
        }

        return response()->json(['message' => 'Position opened successfully']);
    }

    /**
     * Update all open positions' PnL for a user.
     */
    public function updatePnL($positionId)
    {
        $position = Position::whereKey($positionId)->where('user_id', auth()->id())->where('is_open', true)->first();
        if (!$position) {
            return response()->json(['message' => 'Position not found'], 404);
        }

        $price = $this->getCurrentPrice($position->currency);
        if (!$price) {
            return response()->json(['message' => 'Failed to fetch price'], 503);
        }

        $result = DB::transaction(function () use ($position, $price) {
            $lockedPosition = Position::whereKey($position->id)->where('user_id', auth()->id())->lockForUpdate()->first();
            if (!$lockedPosition || !$lockedPosition->is_open) {
                return null;
            }

            $wallet = FutureWallet::whereKey($lockedPosition->futures_wallet_id)->lockForUpdate()->firstOrFail();
            $difference = $lockedPosition->direction === 'long'
                ? bcsub((string) $price, (string) $lockedPosition->entry_price, 8)
                : bcsub((string) $lockedPosition->entry_price, (string) $price, 8);
            $pnl = bcmul($difference, (string) $lockedPosition->size, 8);
            $equity = bcadd((string) $lockedPosition->margin, $pnl, 8);
            $liquidated = bccomp($equity, bcmul((string) $lockedPosition->margin, '0.5', 8), 8) <= 0;

            $lockedPosition->unrealized_pnl = $pnl;
            if ($liquidated) {
                $lockedPosition->is_open = false;
                $wallet->margin = bcsub((string) $wallet->margin, (string) $lockedPosition->margin, 8);
                $wallet->save();
            }
            $lockedPosition->save();

            return [
                'position_id' => $lockedPosition->id,
                'currency' => $lockedPosition->currency,
                'entry_price' => (string) $lockedPosition->entry_price,
                'current_price' => (string) $price,
                'unrealized_pnl' => $pnl,
                'status' => $liquidated ? 'closed (liquidated)' : 'open',
                'direction' => $lockedPosition->direction,
            ];
        });

        if ($result === null) {
            return response()->json(['message' => 'Position is no longer open'], 409);
        }

        return response()->json(['message' => 'PnL updated', 'position' => $result]);
    }


    /**
     * Close an open position.
     */
    public function closePosition($positionId)
    {
        $position = Position::where('id', $positionId)
            ->where('user_id', auth()->id())
            ->where('is_open', true)
            ->first();

        if (!$position) {
            return response()->json(['message' => 'Position not found'], 404);
        }

        $price = $this->getCurrentPrice($position->currency);
        if (!$price) {
            return response()->json(['message' => 'Failed to fetch price'], 500);
        }

        if (!$position || !$position->wallet) {
            return response()->json(['message' => 'Position or wallet not found'], 404);
        }


        $pnl = DB::transaction(function () use ($position, $price) {
            $lockedPosition = Position::whereKey($position->id)->where('user_id', auth()->id())->lockForUpdate()->first();
            if (!$lockedPosition || !$lockedPosition->is_open) {
                return null;
            }

            $wallet = FutureWallet::whereKey($lockedPosition->futures_wallet_id)->lockForUpdate()->firstOrFail();
            $difference = $lockedPosition->direction === 'long'
                ? bcsub((string) $price, (string) $lockedPosition->entry_price, 8)
                : bcsub((string) $lockedPosition->entry_price, (string) $price, 8);
            $realizedPnl = bcmul($difference, (string) $lockedPosition->size, 8);
            $releasedMargin = bcadd((string) $lockedPosition->margin, $realizedPnl, 8);
            if (bccomp($releasedMargin, '0', 8) < 0) {
                $releasedMargin = '0.00000000';
            }

            $wallet->margin = bcsub((string) $wallet->margin, (string) $lockedPosition->margin, 8);
            $wallet->balance = bcadd((string) $wallet->balance, $releasedMargin, 8);
            $wallet->save();

            $lockedPosition->is_open = false;
            $lockedPosition->unrealized_pnl = $realizedPnl;
            $lockedPosition->save();

            return $realizedPnl;
        });

        if ($pnl === null) {
            return response()->json(['message' => 'Position is no longer open'], 409);
        }

        return response()->json([
            'message' => 'Position closed',
            'pnl' => $pnl
        ]);
    }

    /**
     * Get live price from CoinGecko service.
     */
    protected function getCurrentPrice($symbol)
    {
        $symbolMap = [
            'BTC' => 'bitcoin',
            'ETH' => 'ethereum',
            'SOL' => 'solana',
            'BNB' => 'binancecoin',
            'ADA' => 'cardano',
            'XRP' => 'ripple',
        ];

        $coinId = $symbolMap[strtoupper($symbol)] ?? null;

        if (!$coinId) return null;

        $prices = $this->coinGecko->getLivePrices([$coinId]);

        $price = $prices[$coinId]['usd'] ?? null;
        return is_numeric($price) ? number_format((float) $price, 8, '.', '') : null;
    }

    public function getUserPositions(Request $request)
    {
        $user = auth()->user();

        $openPositions = Position::where('user_id', $user->id)
            ->where('is_open', true)
            ->with('wallet')
            ->orderByDesc('created_at')
            ->get();

        $closedPositions = Position::where('user_id', $user->id)
            ->where('is_open', false)
            ->with('wallet')
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'open_positions' => $openPositions,
            'closed_positions' => $closedPositions
        ]);
    }

    public function getUserFutureWallets(Request $request)
    {
        $user = auth()->user();

        $futuresWallets = FutureWallet::where('user_id', $user->id)->get();

        return response()->json([
            'futures_wallets' => $futuresWallets
        ]);
    }

    public function getAvailableFuturesCoinsForUser(Request $request, CoinGeckoService $coinGecko)
    {
        $user = auth()->user();

        // 1. Define symbols available for futures
        $futuresSymbols = ['BTC', 'ETH', 'SOL', 'BNB', 'ADA', 'XRP'];

        // 2. Map symbols to CoinGecko IDs
        $symbolToIdMap = [
            'BTC' => 'bitcoin',
            'ETH' => 'ethereum',
            'SOL' => 'solana',
            'BNB' => 'binancecoin',
            'ADA' => 'cardano',
            'XRP' => 'ripple',
        ];

        // 3. Get user’s future wallets
        $userWallets = FutureWallet::where('user_id', $user->id)->get();

        // 4. Uppercase the wallet currencies
        $userWalletSymbols = $userWallets
            ->pluck('currency')
            ->map(fn($symbol) => strtoupper($symbol))
            ->toArray();

        // 5. Determine which of the user's coins are futures-tradable
        $availableUserCoins = array_intersect($userWalletSymbols, $futuresSymbols);

        // 6. Fetch all coins data once
        $allCoins = $coinGecko->getAllCoinsData();

        // 7. Filter only futures coins from allCoins and format response
        $futuresCoinsData = collect($futuresSymbols)->map(function ($symbol) use ($symbolToIdMap, $allCoins, $userWallets) {
            $coinId = $symbolToIdMap[$symbol] ?? null;

            if (!$coinId) {
                return null;
            }

            $coin = $allCoins->firstWhere('id', $coinId);

            if (!$coin) {
                return null;
            }

            // Get balance from user's wallet, or default to 0
            $wallet = $userWallets->firstWhere('currency', strtoupper($symbol));
            $balance = $wallet ? $wallet->balance : '0.00';

            return [
                'id' => $coin['id'] ?? null,
                'name' => $coin['name'] ?? null,
                'symbol' => strtoupper($coin['symbol'] ?? ''),
                'icon' => $coin['icon'] ?? null,
                'price' => $coin['price'] ?? 0,
                'change_rate_percentage' => $coin['change_rate_percentage'] ?? 0,
                'change_rate_usdt' => $coin['change_rate_usdt'] ?? 0,
                'volume' => $coin['volume'] ?? 0,
                'market_cap' => $coin['market_cap'] ?? 0,
                'market_cap_rank' => $coin['market_cap_rank'] ?? null,
                'balance' => (string)$balance,
            ];
        })->filter()->values(); // Remove nulls and reindex

        return response()->json([
            'futures_available_coins' => $futuresCoinsData,
            'user_futures_wallet_coins' => $userWalletSymbols,
            'user_available_to_trade_futures' => $availableUserCoins,
        ]);
    }
}
