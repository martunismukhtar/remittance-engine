<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CurrencyConversionController;
use App\Http\Controllers\ProfileCompletionController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\WalletController;

Route::post('/register', [RegisterController::class, 'register']);

// Email verification (public - user clicks from email)
Route::get('/verify-email/{token}', [EmailVerificationController::class, 'verify']);

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Profile completion
    Route::post('/profile/complete', [ProfileCompletionController::class, 'complete']);
    Route::get('/profile/status', [ProfileCompletionController::class, 'status']);

    // Email verification resend
    Route::post('/email/verify/resend', [EmailVerificationController::class, 'resend']);

    // Wallet management (require email verification for create wallet)
    Route::get('/wallets', [WalletController::class, 'index']);
    Route::post('/wallets', [WalletController::class, 'store'])->middleware('verified');
    Route::get('/wallets/{id}', [WalletController::class, 'show']);
    Route::post('/wallets/{id}/topup', [WalletController::class, 'topup']);
    Route::delete('/wallets/{id}', [WalletController::class, 'destroy']);

    // Transfer money between currencies (require email verification)
    Route::post('/transfer/{fromCurrency}/{toCurrency}/{amount}', [TransferController::class, 'transfer'])->middleware('verified');
    Route::get('/currency/convert', [CurrencyConversionController::class, 'convert']);
});
