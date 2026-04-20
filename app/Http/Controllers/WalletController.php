<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WalletController extends Controller
{
    /**
     * Get all wallets for the authenticated user
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(): JsonResponse
    {
        $user = auth()->user();
        $wallets = Wallet::where('user_id', $user->id)
            ->orderBy('currency')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $wallets,
            'count' => $wallets->count(),
        ]);
    }

    /**
     * Create a new wallet for the authenticated user
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'currency' => 'required|string|size:3|uppercase',
            'initial_balance' => 'numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $currency = strtoupper($request->input('currency'));
        $initialBalance = $request->input('initial_balance', 0.00);
        $user = auth()->user();

        // Check if user already has a wallet for this currency
        $existingWallet = Wallet::where('user_id', $user->id)
            ->where('currency', $currency)
            ->first();

        if ($existingWallet) {
            return response()->json([
                'success' => false,
                'message' => "You already have a {$currency} wallet with balance {$existingWallet->balance}.",
                'data' => $existingWallet,
            ], 409);
        }

        // Validate supported currencies
        $supportedCurrencies = ['MYR', 'IDR', 'USD', 'SGD', 'EUR', 'GBP', 'JPY'];
        if (!in_array($currency, $supportedCurrencies)) {
            return response()->json([
                'success' => false,
                'message' => "Currency {$currency} is not supported.",
                'supported_currencies' => $supportedCurrencies,
            ], 400);
        }

        try {
            DB::beginTransaction();

            // Create wallet
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'currency' => $currency,
                'balance' => $initialBalance,
            ]);

            // If initial balance > 0, create ledger entry
            if ($initialBalance > 0) {
                DB::table('ledger_entries')->insert([
                    // 'transaction_id' => null, // No transaction for initial funding, or could create a special "initial funding" transaction
                    'wallet_id' => $wallet->id,
                    'entry_type' => 'credit',
                    'amount' => (int) round($initialBalance * 100),
                    'currency' => $currency,
                    'description' => 'Initial wallet funding',
                    'created_at' => now(),
                ]);

                Log::info("Wallet created with initial balance: User {$user->id} created {$currency} wallet with {$initialBalance}");
            } else {
                Log::info("Wallet created: User {$user->id} created {$currency} wallet");
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Wallet created successfully.',
                'data' => $wallet,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to create wallet: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to create wallet. Please try again.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a specific wallet
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $user = auth()->user();
        $wallet = Wallet::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$wallet) {
            return response()->json([
                'success' => false,
                'message' => 'Wallet not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $wallet,
        ]);
    }

    /**
     * Add funds to a wallet
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function topup(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $amount = (float) $request->input('amount');
        $notes = $request->input('notes', 'Wallet top-up');
        $user = auth()->user();

        $wallet = Wallet::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$wallet) {
            return response()->json([
                'success' => false,
                'message' => 'Wallet not found.',
            ], 404);
        }

        try {
            DB::beginTransaction();

            // Lock wallet for update
            $wallet = Wallet::where('id', $wallet->id)
                ->lockForUpdate()
                ->first();

            // Create transaction record
            $transactionId = DB::table('transactions')->insertGetId([
                'reference_id' => \Illuminate\Support\Str::uuid(),
                'type' => 'topup',
                'status' => 'completed',
                'created_at' => now(),
            ]);

            // Create ledger entry
            DB::table('ledger_entries')->insert([
                'transaction_id' => $transactionId,
                'wallet_id' => $wallet->id,
                'entry_type' => 'credit',
                'amount' => (int) round($amount * 100),
                'currency' => $wallet->currency,
                'description' => $notes,
                'created_at' => now(),
            ]);

            // Update wallet balance
            $wallet->balance += $amount;
            $wallet->save();

            DB::commit();

            Log::info("Wallet top-up successful: User {$user->id} topped up {$amount} {$wallet->currency}");

            return response()->json([
                'success' => true,
                'message' => 'Wallet topped up successfully.',
                'data' => [
                    'wallet' => $wallet,
                    'transaction_id' => $transactionId,
                    'amount_added' => $amount,
                    'new_balance' => $wallet->balance,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to top-up wallet: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to top-up wallet. Please try again.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a wallet (only if balance is zero)
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $user = auth()->user();
        $wallet = Wallet::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$wallet) {
            return response()->json([
                'success' => false,
                'message' => 'Wallet not found.',
            ], 404);
        }

        if ($wallet->balance > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete wallet with balance. Current balance: {$wallet->balance} {$wallet->currency}. Please transfer or withdraw funds first.",
            ], 400);
        }

        try {
            DB::beginTransaction();

            $currency = $wallet->currency;
            $walletId = $wallet->id;

            // Delete wallet
            $wallet->delete();

            // Delete related ledger entries (optional, for clean up)
            DB::table('ledger_entries')
                ->where('wallet_id', $walletId)
                ->delete();

            DB::commit();

            Log::info("Wallet deleted: User {$user->id} deleted {$currency} wallet");

            return response()->json([
                'success' => true,
                'message' => 'Wallet deleted successfully.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to delete wallet: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete wallet. Please try again.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
