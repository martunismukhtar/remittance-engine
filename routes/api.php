<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CurrencyConversionController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\WalletController;

Route::post('/register', [RegisterController::class, 'register']);

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Wallet management
    Route::get('/wallets', [WalletController::class, 'index']);
    Route::post('/wallets', [WalletController::class, 'store']);
    Route::get('/wallets/{id}', [WalletController::class, 'show']);
    Route::post('/wallets/{id}/topup', [WalletController::class, 'topup']);
    Route::delete('/wallets/{id}', [WalletController::class, 'destroy']);

    // Transfer money between currencies
    Route::post('/transfer/{fromCurrency}/{toCurrency}/{amount}', [TransferController::class, 'transfer']);
    Route::get('/currency/convert', [CurrencyConversionController::class, 'convert']);
});
