<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Mail\EmailVerificationNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmailVerificationController extends Controller
{
    /**
     * Verify email address using token
     *
     * @param string $token
     * @return \Illuminate\Http\JsonResponse
     */
    public function verify(string $token): JsonResponse
    {
        // Find verification record
        $verification = DB::table('email_verifications')
            ->where('token', $token)
            ->first();

        if (!$verification) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid verification token.',
            ], 404);
        }

        // Check if token is expired (60 minutes)
        $tokenAge = now()->diffInMinutes($verification->created_at);
        if ($tokenAge > 60) {
            // Delete expired token
            DB::table('email_verifications')
                ->where('id', $verification->id)
                ->delete();

            return response()->json([
                'success' => false,
                'message' => 'Verification token has expired. Please request a new verification email.',
            ], 400);
        }

        // Find user
        $user = User::find($verification->user_id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
            ], 404);
        }

        // Check if already verified
        if ($user->email_verified_at !== null) {
            return response()->json([
                'success' => true,
                'message' => 'Email is already verified.',
            ], 200);
        }

        // Mark email as verified
        $user->email_verified_at = now();
        $user->save();

        // Delete verification token
        DB::table('email_verifications')
            ->where('id', $verification->id)
            ->delete();

        Log::info("Email verified successfully for user: {$user->email}");

        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully! You can now login.',
            'data' => [
                'user_id' => $user->id,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
            ]
        ], 200);
    }

    /**
     * Resend verification email
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resend(Request $request): JsonResponse
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated.',
            ], 401);
        }

        // Check if already verified
        if ($user->email_verified_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Email is already verified.',
            ], 400);
        }

        // Delete old verification tokens
        DB::table('email_verifications')
            ->where('user_id', $user->id)
            ->delete();

        // Generate new verification token
        $verificationToken = Str::random(64);

        // Store new verification token
        DB::table('email_verifications')->insert([
            'user_id' => $user->id,
            'token' => $verificationToken,
            'created_at' => now(),
        ]);

        // Generate verification URL
        $verificationUrl = config('app.url') . '/api/verify-email/' . $verificationToken;

        // Send verification email (asynchronous using queue)
        try {
            Mail::to($user->email)->queue(new EmailVerificationNotification($user, $verificationUrl));
            Log::info("Verification email resent for user: {$user->email}");
        } catch (\Exception $e) {
            Log::error("Failed to resend verification email: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification email. Please try again.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Verification email has been resent. Please check your inbox.',
        ], 200);
    }
}
