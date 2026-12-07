<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\P2P;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class P2PController extends Controller
{
    //----------------------Buy Ad Methods----------------------//
    public function createBuyAd(Request $request)
    {
        $validated = $request->validate([
            'currency' => 'required|string|max:10',
            'amount' => 'required|numeric|decimal:0,8|min:0.0001',
            'fiat_amount' => 'required|numeric|decimal:0,2|min:0.01',
            'fiat_currency' => 'required|string|max:10',
            'payment_method' => 'required|string|max:255',
            'payment_details' => 'nullable|string', // <- added
        ]);

        $p2p = P2P::create([
            'user_id' => Auth::id(),
            'trade_type' => 'buy',
            'currency' => $validated['currency'],
            'amount' => $validated['amount'],
            'fiat_amount' => $validated['fiat_amount'],
            'fiat_currency' => $validated['fiat_currency'],
            'payment_method' => $validated['payment_method'],
            'payment_details' => $validated['payment_details'] ?? null, // <- added
            'transfer_status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Buy P2P ad created successfully.',
            'data' => $p2p,
        ], 200);
    }


    public function getBuyAds()
    {
        try {
            $buyAds = P2P::with('user:id,name') // eager load user name
                ->where('trade_type', 'buy')
                ->where('transfer_status', 'pending')
                ->where('user_id', '!=', Auth::id()) // exclude current user's ads
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'message' => 'Buy ads retrieved successfully.',
                'data' => $buyAds,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve buy ads.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function editBuyAd(Request $request, $id)
    {
        $validated = $request->validate([
            'currency' => 'sometimes|required|string|max:10',
            'amount' => 'sometimes|required|numeric|decimal:0,8|min:0.0001',
            'fiat_amount' => 'sometimes|required|numeric|decimal:0,2|min:0.01',
            'fiat_currency' => 'sometimes|required|string|max:10',
            'payment_method' => 'sometimes|required|string|max:255',
            'payment_details' => 'nullable|string',
        ]);

        $p2p = P2P::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('trade_type', 'buy')
            ->where('transfer_status', 'pending')
            ->first();

        if (!$p2p) {
            return response()->json(['message' => 'Buy ad not found or unauthorized'], 404);
        }

        $p2p->update($validated);

        return response()->json([
            'message' => 'Buy ad updated successfully.',
            'data' => $p2p,
        ], 200);
    }


    public function deleteBuyAd($id)
    {
        $p2p = P2P::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('trade_type', 'buy')
            ->where('transfer_status', 'pending')
            ->first();

        if (!$p2p) {
            return response()->json(['message' => 'Buy ad not found or unauthorized'], 404);
        }

        $p2p->delete();

        return response()->json(['message' => 'Buy ad deleted successfully.'], 200);
    }




    //----------------------Sell Ad Methods----------------------//


    public function createSellAd(Request $request)
    {
        $validated = $request->validate([
            'currency' => 'required|string|max:10',
            'amount' => 'required|numeric|decimal:0,8|min:0.0001',
            'fiat_amount' => 'required|numeric|decimal:0,2|min:0.01',
            'fiat_currency' => 'required|string|max:10',
            'payment_method' => 'required|string|max:255',
            'payment_details' => 'nullable|string', // <- added
        ]);

        $p2p = P2P::create([
            'user_id' => Auth::id(),
            'trade_type' => 'sell',
            'currency' => $validated['currency'],
            'amount' => $validated['amount'],
            'fiat_amount' => $validated['fiat_amount'],
            'fiat_currency' => $validated['fiat_currency'],
            'payment_method' => $validated['payment_method'],
            'payment_details' => $validated['payment_details'] ?? null, // <- added
            'transfer_status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Sell P2P ad created successfully.',
            'data' => $p2p,
        ], 200);
    }

    public function editSellAd(Request $request, $id)
    {
        $validated = $request->validate([
            'currency' => 'sometimes|required|string|max:10',
            'amount' => 'sometimes|required|numeric|decimal:0,8|min:0.0001',
            'fiat_amount' => 'sometimes|required|numeric|decimal:0,2|min:0.01',
            'fiat_currency' => 'sometimes|required|string|max:10',
            'payment_method' => 'sometimes|required|string|max:255',
            'payment_details' => 'nullable|string',
        ]);

        $p2p = P2P::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('trade_type', 'sell')
            ->where('transfer_status', 'pending')
            ->first();

        if (!$p2p) {
            return response()->json(['message' => 'Sell ad not found or unauthorized'], 404);
        }

        $p2p->update($validated);

        return response()->json([
            'message' => 'Sell ad updated successfully.',
            'data' => $p2p,
        ], 200);
    }

    public function deleteSellAd($id)
    {
        $p2p = P2P::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('trade_type', 'sell')
            ->where('transfer_status', 'pending')
            ->first();

        if (!$p2p) {
            return response()->json(['message' => 'Sell ad not found or unauthorized'], 404);
        }

        $p2p->delete();

        return response()->json(['message' => 'Sell ad deleted successfully.'], 200);
    }


    public function getSellAds()
    {
        try {
            $sellAds = P2P::with('user:id,name') // eager load user name
                ->where('trade_type', 'sell')
                ->where('transfer_status', 'pending')
                ->where('user_id', '!=', Auth::id()) // exclude current user's ads
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'message' => 'Sell ads retrieved successfully.',
                'data' => $sellAds,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve sell ads.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    //-----------------------Trade Methods----------------------//

    public function startTrade(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric|decimal:0,8|min:0.0001',
        ]);

        $p2p = DB::transaction(function () use ($id, $request) {
            $ad = P2P::whereKey($id)->lockForUpdate()->first();
            if (!$ad) {
                return ['error' => 'not_found'];
            }

            if ((int) $ad->user_id === (int) Auth::id()) {
                return ['error' => 'self_trade'];
            }

            if ($ad->transfer_status === 'in_progress' && $ad->started_at && $ad->started_at->lte(now()->subMinutes(15))) {
                $ad->transfer_status = 'pending';
                $ad->counterparty_id = null;
                $ad->taken_amount = null;
                $ad->started_at = null;
                $ad->save();
            }

            if ($ad->transfer_status !== 'pending') {
                return ['error' => 'unavailable'];
            }

            $amount = bcadd((string) $request->amount, '0', 8);
            if (bccomp($amount, (string) $ad->amount, 8) > 0) {
                return ['error' => 'exceeds_amount'];
            }

            $ad->counterparty_id = Auth::id();
            $ad->transfer_status = 'in_progress';
            $ad->taken_amount = $amount;
            $ad->started_at = now();
            $ad->save();

            return ['ad' => $ad];
        }, 3);

        if (isset($p2p['error'])) {
            [$message, $status] = match ($p2p['error']) {
                'not_found' => ['Ad not found.', 404],
                'self_trade' => ['You cannot accept your own ad.', 403],
                'exceeds_amount' => ['Requested amount exceeds available amount.', 400],
                default => ['This ad is not available.', 409],
            };
            return response()->json(['message' => $message], $status);
        }
        $p2p = $p2p['ad'];

        return response()->json([
            'message' => 'You have successfully accepted this trade.',
            'data' => $p2p,
        ]);
    }

    public function completeTrade(Request $request, $id)
    {
        $currentAd = P2P::find($id);
        if (!$currentAd) {
            return response()->json(['message' => 'Trade not found.'], 404);
        }
        if ((int) $currentAd->counterparty_id !== (int) Auth::id()) {
            return response()->json(['message' => 'Only the accepted counterparty can submit payment proof.'], 403);
        }

        $request->validate([
            'payment_proof' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $result = DB::transaction(function () use ($id, $request) {
            $ad = P2P::whereKey($id)->lockForUpdate()->first();
            if (!$ad) {
                return ['error' => 'not_found'];
            }
            if ((int) $ad->counterparty_id !== (int) Auth::id()) {
                return ['error' => 'forbidden'];
            }
            if ($ad->transfer_status !== 'in_progress' || !$ad->taken_amount || !$ad->counterparty_id) {
                return ['error' => 'not_in_progress'];
            }
            if (!$ad->started_at || $ad->started_at->lte(now()->subMinutes(15))) {
                $ad->transfer_status = 'pending';
                $ad->counterparty_id = null;
                $ad->taken_amount = null;
                $ad->started_at = null;
                $ad->save();
                return ['error' => 'expired'];
            }

            $ad->addMediaFromRequest('payment_proof')->toMediaCollection('payment_proofs');

            $takenAmount = (string) $ad->taken_amount;
            $remainingAmount = bcsub((string) $ad->amount, $takenAmount, 8);
            $fiatTaken = bcdiv(bcmul((string) $ad->fiat_amount, $takenAmount, 12), (string) $ad->amount, 2);
            $remainingFiat = bcsub((string) $ad->fiat_amount, $fiatTaken, 2);

            $ad->amount = bccomp($remainingAmount, '0', 8) > 0 ? $remainingAmount : '0.00000000';
            $ad->fiat_amount = bccomp($remainingFiat, '0', 2) > 0 ? $remainingFiat : '0.00';
            $ad->counterparty_id = null;
            $ad->taken_amount = null;
            $ad->started_at = null;
            $ad->transfer_status = bccomp((string) $ad->amount, '0', 8) > 0 ? 'pending' : 'completed';
            $ad->save();

            return ['ad' => $ad];
        }, 3);

        if (isset($result['error'])) {
            [$message, $status] = match ($result['error']) {
                'not_found' => ['Trade not found.', 404],
                'forbidden' => ['Only the accepted counterparty can submit payment proof.', 403],
                'expired' => ['This trade expired. Please start the trade again.', 408],
                default => ['This trade is not in progress.', 409],
            };
            return response()->json(['message' => $message], $status);
        }
        $p2p = $result['ad'];

        return response()->json([
            'message' => 'Trade has been successfully completed.',
            'data' => $p2p,
        ]);
    }

    public function cancelTrade($id)
    {
        $result = DB::transaction(function () use ($id) {
            $ad = P2P::whereKey($id)->lockForUpdate()->first();
            if (!$ad) {
                return ['error' => 'not_found'];
            }
            if ((int) Auth::id() !== (int) $ad->user_id && (int) Auth::id() !== (int) $ad->counterparty_id) {
                return ['error' => 'forbidden'];
            }
            if ($ad->transfer_status !== 'in_progress') {
                return ['error' => 'invalid_state'];
            }

            $ad->transfer_status = 'pending';
            $ad->counterparty_id = null;
            $ad->taken_amount = null;
            $ad->started_at = null;
            $ad->save();
            return ['ad' => $ad];
        }, 3);

        if (($result['error'] ?? null) === 'not_found') {
            return response()->json(['message' => 'Trade not found.'], 404);
        }
        if (($result['error'] ?? null) === 'forbidden') {
            return response()->json(['message' => 'Unauthorized to cancel this trade.'], 403);
        }
        if (isset($result['error'])) {
            return response()->json(['message' => 'Trade cannot be cancelled.'], 400);
        }
        $p2p = $result['ad'];

        return response()->json([
            'message' => 'Trade has been cancelled successfully.',
            'data' => $p2p,
        ]);
    }

    public function getMyAds()
    {
        $ads = P2P::where('user_id', Auth::id())->get();

        return response()->json([
            'message' => 'Your ads retrieved successfully.',
            'data' => $ads,
        ]);
    }
}
