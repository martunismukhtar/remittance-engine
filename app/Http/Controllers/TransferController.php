<?php

namespace App\Http\Controllers;

use App\Models\SystemWallet;
use App\Models\Transfer;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TransferController extends Controller
{
    /**
     * Transfer money from one currency to another
     *
     * This function implements a complete remittance system with:
     * - Idempotency key handling to prevent duplicate requests
     * - Transaction parent record for global tracking
     * - Ledger entries for financial audit trail
     * - FX rate storage for historical reference
     * - System wallet integration for liquidity management
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $fromCurrency
     * @param  string  $toCurrency
     * @param  float  $amount
     * @return \Illuminate\Http\JsonResponse
     */
    public function transfer(Request $request, string $fromCurrency, string $toCurrency, float $amount): JsonResponse
    {
        // Validate currency codes
        $fromCurrency = strtoupper($fromCurrency);
        $toCurrency = strtoupper($toCurrency);

        if (strlen($fromCurrency) !== 3 || strlen($toCurrency) !== 3) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid currency codes. Currency codes must be 3 characters.',
            ], 400);
        }

        if ($amount <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Amount must be greater than 0.',
            ], 400);
        }

        if ($fromCurrency === $toCurrency) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot transfer to the same currency.',
            ], 400);
        }

        $user = auth()->user();

        // Validate and check idempotency key
        $idempotencyKey = $request->header('Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json([
                'success' => false,
                'message' => 'Idempotency-Key header is required.',
            ], 400);
        }

        // Check for duplicate request
        $existingKey = DB::table('idempotency_keys')
            ->where('key', $idempotencyKey)
            ->first();

        if ($existingKey) {
            Log::info("Duplicate request detected with idempotency key: {$idempotencyKey}");
            return response()->json(json_decode($existingKey->response, true), 200);
        }

        try {
            DB::beginTransaction();

            // Lock source wallet for update to prevent race conditions
            $sourceWallet = Wallet::where('user_id', $user->id)
                ->where('currency', $fromCurrency)
                ->lockForUpdate()
                ->first();

            if (!$sourceWallet) {
                return response()->json([
                    'success' => false,
                    'message' => "You don't have a {$fromCurrency} wallet. Please create one first.",
                ], 404);
            }

            // Check if source wallet has sufficient balance
            if (!$sourceWallet->hasSufficientBalance($amount)) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient balance. Your {$fromCurrency} wallet has {$sourceWallet->balance}.",
                ], 400);
            }

            // Get exchange rate from API
            $conversionResult = $this->getConversionRate($fromCurrency, $toCurrency, $amount);

            if (!$conversionResult['success']) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to get exchange rate. Please try again.',
                    'error' => $conversionResult['message'] ?? 'Unknown error',
                ], 500);
            }

            $toAmount = $conversionResult['data']['converted_amount'];
            $exchangeRate = $conversionResult['data']['rate'];
            $rateTimestamp = $conversionResult['data']['timestamp'];

            // Store FX rate in database for historical reference
            DB::table('fx_rates')->insert([
                'base_currency' => $fromCurrency,
                'quote_currency' => $toCurrency,
                'rate' => $exchangeRate,
                'source' => 'api',
                'created_at' => now(),
            ]);

            // Calculate fees (example: 1% of transfer amount, minimum 0.50)
            $fee = max($amount * 0.01, 0.50);
            $totalDeduction = $amount + $fee;

            // Verify sufficient balance including fees
            if (!$sourceWallet->hasSufficientBalance($totalDeduction)) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient balance including fees. Required: {$totalDeduction} {$fromCurrency}, Available: {$sourceWallet->balance} {$fromCurrency}",
                ], 400);
            }

            // Get or create destination wallet
            $destWallet = Wallet::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'currency' => $toCurrency,
                ],
                [
                    'balance' => 0.00,
                ]
            );

            // Create parent Transaction record (root of all financial activities)
            $transactionReference = Str::uuid();
            $transactionId = DB::table('transactions')->insertGetId([
                'reference_id' => $transactionReference,
                'type' => 'transfer',
                'status' => 'pending',
                'created_at' => now(),
            ]);

            // Create Transfer record (business logic layer)
            $transferId = DB::table('transfers')->insertGetId([
                'sender_id' => $user->id,
                'receiver_id' => $request->receiver_id,
                'transaction_id' => $transactionId,
                'from_currency' => $fromCurrency,
                'to_currency' => $toCurrency,
                'amount' => $amount,  // Store as float
                'converted_amount' => $toAmount,  // Store as float
                'fx_rate' => $exchangeRate,
                'fee' => $fee,  // Store as float
                'status' => 'pending',
                'created_at' => now(),
            ]);
            $transferReference = $transferId;  // Use ID as reference since no reference column

            // Get or create system wallets for both currencies with lock
            $systemFromWallet = SystemWallet::where('currency', $fromCurrency)
                ->lockForUpdate()
                ->first();

            $systemToWallet = SystemWallet::where('currency', $toCurrency)
                ->lockForUpdate()
                ->first();

            if (!$systemFromWallet || !$systemToWallet) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'System wallets not configured for this currency pair. Please contact support.',
                ], 500);
            }

            // Check if system has sufficient liquidity in target currency
            if (!$systemToWallet->hasSufficientBalance($toAmount)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient liquidity in the system for this currency conversion. Please try again later.',
                ], 500);
            }

            // Create ledger entries (source of truth for financial movements)

            // 1. Debit source wallet (transfer amount)
            DB::table('ledger_entries')->insert([
                'transaction_id' => $transactionId,
                'wallet_id' => $sourceWallet->id,
                'entry_type' => 'debit',
                'amount' => $amount,
                'currency' => $fromCurrency,
                'description' => 'Transfer amount',
                'created_at' => now(),
            ]);

            // 2. Debit source wallet (fee)
            DB::table('ledger_entries')->insert([
                'transaction_id' => $transactionId,
                'wallet_id' => $sourceWallet->id,
                'entry_type' => 'debit',
                'amount' => $fee,
                'currency' => $fromCurrency,
                'description' => 'Transfer fee',
                'created_at' => now(),
            ]);

            // 3. Credit system wallet (source currency) - liquidity bridge receives
            DB::table('ledger_entries')->insert([
                'transaction_id' => $transactionId,
                'wallet_id' => $systemFromWallet->id,
                'entry_type' => 'credit',
                'amount' => $amount,
                'currency' => $fromCurrency,
                'description' => 'Liquidity inflow from user transfer',
                'created_at' => now(),
            ]);

            // 4. Credit system wallet (fee - source currency) - revenue
            DB::table('ledger_entries')->insert([
                'transaction_id' => $transactionId,
                'wallet_id' => $systemFromWallet->id,
                'entry_type' => 'credit',
                'amount' => $fee,
                'currency' => $fromCurrency,
                'description' => 'Transfer fee revenue',
                'created_at' => now(),
            ]);

            // 5. Debit system wallet (target currency) - liquidity bridge provides
            DB::table('ledger_entries')->insert([
                'transaction_id' => $transactionId,
                'wallet_id' => $systemToWallet->id,
                'entry_type' => 'debit',
                'amount' => $toAmount,
                'currency' => $toCurrency,
                'description' => 'Liquidity outflow for currency conversion',
                'created_at' => now(),
            ]);

            // 6. Credit destination wallet (converted amount)
            DB::table('ledger_entries')->insert([
                'transaction_id' => $transactionId,
                'wallet_id' => $destWallet->id,
                'entry_type' => 'credit',
                'amount' => $toAmount,
                'currency' => $toCurrency,
                'description' => 'Received currency conversion',
                'created_at' => now(),
            ]);

            // Update all wallet balances based on ledger entries

            // Source wallet: debit amount + fee
            $sourceWallet->balance -= $totalDeduction;
            $sourceWallet->save();

            // Destination wallet: credit converted amount
            $destWallet->balance += $toAmount;
            $destWallet->save();

            // System from wallet: credit amount + fee (receives liquidity)
            $systemFromWallet->balance += ($amount + $fee);
            $systemFromWallet->save();

            // System to wallet: debit converted amount (provides liquidity)
            $systemToWallet->balance -= $toAmount;
            $systemToWallet->save();

            // Update transaction and transfer status to completed
            DB::table('transactions')
                ->where('id', $transactionId)
                ->update(['status' => 'completed']);

            DB::table('transfers')
                ->where('id', $transferId)
                ->update(['status' => 'completed']);

            // Store idempotency key response
            $responseData = [
                'success' => true,
                'message' => 'Transfer completed successfully.',
                'data' => [
                    'transaction_reference' => $transactionReference,
                    'transfer_reference' => $transferReference,
                    'from_currency' => $fromCurrency,
                    'to_currency' => $toCurrency,
                    'from_amount' => $amount,
                    'to_amount' => $toAmount,
                    'fee' => $fee,
                    'exchange_rate' => $exchangeRate,
                    'status' => 'completed',
                    'created_at' => now()->toISOString(),
                ],
            ];

            DB::table('idempotency_keys')->insert([
                'key' => $idempotencyKey,
                'request_hash' => hash('sha256', json_encode($request->all())),
                'response' => json_encode($responseData),
                'created_at' => now(),
            ]);

            DB::commit();

            Log::info("Transfer completed: {$transferReference} - User {$user->id} transferred {$amount} {$fromCurrency} to {$toAmount} {$toCurrency} (Fee: {$fee} {$fromCurrency})");

            return response()->json($responseData, 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Transfer failed: " . $e->getMessage() . "\n" . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'An error occurred during transfer. Please try again.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get conversion rate from API
     *
     * @param string $from
     * @param string $to
     * @param float $amount
     * @return array
     */
    private function getConversionRate(string $from, string $to, float $amount): array
    {
        $accessKey = env('EXCHANGE_RATE_KEY');

        if (!$accessKey) {
            return [
                'success' => false,
                'message' => 'EXCHANGE_RATE_KEY is not configured',
            ];
        }

        try {
            // Call exchange rate API
            $url = "https://v6.exchangerate-api.com/v6/$accessKey/pair/$from/$to/$amount";

            $response = Http::timeout(10)->get($url);
            $data = $response->json();

            if ($response->successful() && isset($data['result']) && $data['result'] === 'success') {
                return [
                    'success' => true,
                    'data' => [
                        'from_currency' => $from,
                        'to_currency' => $to,
                        'amount' => $amount,
                        'converted_amount' => $data['conversion_result'],
                        'rate' => $data['conversion_rate'] ?? null,
                        'timestamp' => $data['time_last_update_unix'] ?? null,
                    ],
                ];
            }

            $errorMessage = $data['error-type'] ?? 'Unknown error';
            Log::warning("Exchange rate API failed: {$errorMessage}");

            return [
                'success' => false,
                'message' => $errorMessage,
            ];

        } catch (\Exception $e) {
            Log::error("Exchange rate API error: " . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to connect to exchange rate service',
            ];
        }
    }
}
