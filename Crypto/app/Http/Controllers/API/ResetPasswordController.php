<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ResetPasswordController extends Controller
{
    public function sendResetOtp(Request $request)
    {
        // Validate request
        $validated = $request->validate(['email' => 'required|email']);

        $user = User::where('email', $validated['email'])->first();
        $genericResponse = response()->json([
            'message' => 'If the account exists, a reset code will be sent to its email address.',
        ], 200);

        if (!$user) {
            return $genericResponse;
        }

        // Check if OTP was sent recently (within 5 minutes)
        if ($user->otp_expires_at && now()->lt($user->otp_expires_at)) {
            return $genericResponse;
        }

        $otp = random_int(100000, 999999);

        $user->update([
            'otp' => $otp,
            'otp_expires_at' => now()->addMinutes(5),
            'password_change_verified_at' => null,
        ]);

        // Send OTP email
        try {
            Mail::send([], [], function ($message) use ($validated, $otp) {
                $message->to($validated['email'])
                    ->from('support@bitwest.online', 'BitWest Support')
                    ->subject('Reset Password - OTP Code')
                    ->html("<p>Your OTP code to reset your password is: <strong>$otp</strong></p><p>This OTP will expire in 5 minutes.</p>");
            });

            return $genericResponse;
        } catch (\Exception $e) {
            Log::warning('Password reset email could not be sent.', ['user_id' => $user->id]);

            return $genericResponse;
        }
    }

    
    public function verifyResetPasswordOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $verified = DB::transaction(function () use ($request): bool {
            $user = User::where('email', $request->email)->lockForUpdate()->first();

            if (
                !$user
                || !$user->otp
                || !$user->otp_expires_at
                || !$user->otp_expires_at->isFuture()
                || !hash_equals((string) $user->otp, (string) $request->otp)
            ) {
                return false;
            }

            $user->update([
                'otp' => null,
                'otp_expires_at' => null,
                'password_change_verified_at' => now(),
            ]);

            return true;
        });

        if (!$verified) {
            return response()->json(['error' => 'Invalid or expired OTP.'], 400);
        }

        return response()->json(['message' => 'You can now reset your password now.'], 200);
    }


    public function reset(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $updated = DB::transaction(function () use ($request): bool {
            $user = User::where('email', $request->email)->lockForUpdate()->first();

            if (
                !$user
                || !$user->email_verified_at
                || !$user->hasRecentPasswordChangeVerification()
            ) {
                return false;
            }

            $user->update([
                'password' => Hash::make($request->password),
                'password_change_verified_at' => null,
                'otp' => null,
                'otp_expires_at' => null,
            ]);

            return true;
        });

        if (!$updated) {
            return response()->json(['error' => 'A recent email verification is required.'], 403);
        }

        return response()->json(['message' => 'Password reset successfully. You can now log in.'], 200);
    }
}
