<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\SystemWallet;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TransferService
{
    /**
     * Execute money transfer from one currency to another
     *
     * @param \App\Models\User $sender
     * @param int $receiverId
     * @param string $fromCurrency
     * @param string $toCurrency
     * @param float $amount
     * @return array
     */
    public function executeTransfer(User $sender, int $receiverId, string $fromCurrency, string $toCurrency, float $amount): array
    {
        try {
            DB::beginTransaction();

            // Lock source wallet for update to prevent race conditions
            $sourceWallet = Wallet::where('user_id', $sender->id)
                ->where('currency', $fromCurrency)
                ->lockForUpdate()
                ->first();

            if (!$sourceWallet) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => "You don't have a {$fromCurrency} wallet. Please create one first.",
                    'status_code' => 404
                ];
            }

            // Check if source wallet has sufficient balance
            if (!$sourceWallet->hasSufficientBalance($amount)) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => "Insufficient balance. Your {$fromCurrency} wallet has {$sourceWallet->balance}.",
                    'status_code' => 400
                ];
            }

            // Get exchange rate from API
            $conversionResult = $this->getConversionRate($fromCurrency, $toCurrency, $amount);

            if (!$conversionResult['success']) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'Failed to get exchange rate. Please try again.',
                    'error' => $conversionResult['message'] ?? 'Unknown error',
                    'status_code' => 500
                ];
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
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => "Insufficient balance including fees. Required: {$totalDeduction} {$fromCurrency}, Available: {$sourceWallet->balance} {$fromCurrency}",
                    'status_code' => 400
                ];
            }

            // Get or create destination wallet
            $destWallet = Wallet::firstOrCreate(
                [
                    'user_id' => $receiverId,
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
                'sender_id' => $sender->id,
                'receiver_id' => $receiverId,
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
                return [
                    'success' => false,
                    'message' => 'System wallets not configured for this currency pair. Please contact support.',
                    'status_code' => 500
                ];
            }

            // Check if system has sufficient liquidity in target currency
            if (!$systemToWallet->hasSufficientBalance($toAmount)) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'Insufficient liquidity in the system for this currency conversion. Please try again later.',
                    'status_code' => 500
                ];
            }

            // Create ledger entries (source of truth for financial movements)

            // 1. Sender (DEBIT)
            LedgerEntry::create([
                'transaction_id' => $transactionId,
                'wallet_id' => $sourceWallet->id,
                'entry_type' => 'debit',
                'amount' => $amount,
                'currency' => $fromCurrency,
                'description' => "Transfer to {$toCurrency} - Amount",
                'created_at' => now(),
            ]);

            // 2. System source currency (CREDIT)
            LedgerEntry::create([
                'transaction_id' => $transactionId,
                'system_wallet_id' => $systemFromWallet->id,
                'entry_type' => 'credit',
                'amount' => $amount,
                'currency' => $fromCurrency,
                'description' => 'Liquidity inflow from user transfer',
                'created_at' => now(),
            ]);

            // 3. System target currency (DEBIT)
            LedgerEntry::create([
                'transaction_id' => $transactionId,
                'system_wallet_id' => $systemToWallet->id,
                'entry_type' => 'debit',
                'amount' => $toAmount,
                'currency' => $toCurrency,
                'description' => 'Liquidity outflow for currency conversion',
                'created_at' => now(),
            ]);

            // 4. Receiver (CREDIT)
            LedgerEntry::create([
                'transaction_id' => $transactionId,
                'wallet_id' => $destWallet->id,
                'entry_type' => 'credit',
                'amount' => $toAmount,
                'currency' => $toCurrency,
                'description' => 'Transfer amount',
                'created_at' => now(),
            ]);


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

            DB::commit();

            Log::info("Transfer completed: {$transferReference} - User {$sender->id} transferred {$amount} {$fromCurrency} to {$toAmount} {$toCurrency} (Fee: {$fee} {$fromCurrency})");

            return [
                'success' => true,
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
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Transfer failed: " . $e->getMessage() . "\n" . $e->getTraceAsString());

            return [
                'success' => false,
                'message' => 'An error occurred during transfer. Please try again.',
                'error' => $e->getMessage(),
                'status_code' => 500
            ];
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
