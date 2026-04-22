<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Mail\EmailVerificationNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    /**
     * Register a new user.
     *
     * @param  \App\Http\Requests\RegisterRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'country' => $request->country,
        ]);

        // Generate verification token
        $verificationToken = Str::random(64);

        // Store verification token in database
        DB::table('email_verifications')->insert([
            'user_id' => $user->id,
            'token' => $verificationToken,
            'created_at' => now(),
        ]);

        // Generate verification URL
        $verificationUrl = rtrim(config('app.url'), '/') . '/api/verify-email/' . $verificationToken;

        Log::info("Verification URL generated: {$verificationUrl}");

        // Send verification email (asynchronous using queue)
        try {
            Mail::to($user->email)->queue(new EmailVerificationNotification($user, $verificationUrl));
            Log::info("Verification email queued for user: {$user->email}");
        } catch (\Exception $e) {
            Log::error("Failed to queue verification email: " . $e->getMessage());
            // Continue even if email fails, the user is already registered
        }

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil. Silakan cek email Anda untuk verifikasi.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'country' => $user->country,
                'email_verified' => false,
                'created_at' => $user->created_at,
            ]
        ], 201);
    }
}
