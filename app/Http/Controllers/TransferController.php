<?php

namespace App\Http\Controllers;

use App\Services\TransferService;
use App\Models\User;
use App\Mail\TransferCompletedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TransferController extends Controller
{
    protected TransferService $transferService;

    public function __construct(TransferService $transferService)
    {
        $this->transferService = $transferService;
    }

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

        $receiver = User::find($request->receiver_id);

        if (!$receiver) {
            return response()->json([
                'success' => false,
                'message' => 'Receiver not found.',
            ], 404);
        }

        if ($receiver->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot transfer to yourself.',
            ], 400);
        }

        // Transfer ke service
        $result = $this->transferService->executeTransfer($user, $request->receiver_id, $fromCurrency, $toCurrency, $amount);

        // Check if transfer failed
        if (!$result['success']) {
            $statusCode = $result['status_code'] ?? 500;
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'error' => $result['error'] ?? null,
            ], $statusCode);
        }

        // Send email notification to sender (asynchronous using queue)
        try {
            Mail::to($user->email)->queue(new TransferCompletedNotification(
                $result['from_currency'],
                $result['to_currency'],
                $result['from_amount'],
                $result['to_amount'],
                $result['fee'],
                $result['exchange_rate'],
                $result['transaction_reference'],
                $result['transfer_reference'],
                $receiver->name,
                $result['created_at']
            ));
            Log::info("Transfer notification email queued for user: {$user->email}");
        } catch (\Exception $e) {
            Log::error("Failed to queue transfer notification email: " . $e->getMessage());
            // Continue even if email fails, the transaction is already completed
        }

        // Store idempotency key response
        $responseData = [
            'success' => true,
            'message' => 'Transfer completed successfully.',
            'data' => [
                'transaction_reference' => $result['transaction_reference'],
                'transfer_reference' => $result['transfer_reference'],
                'from_currency' => $result['from_currency'],
                'to_currency' => $result['to_currency'],
                'from_amount' => $result['from_amount'],
                'to_amount' => $result['to_amount'],
                'fee' => $result['fee'],
                'exchange_rate' => $result['exchange_rate'],
                'status' => $result['status'],
                'created_at' => $result['created_at'],
            ],
        ];

        DB::table('idempotency_keys')->insert([
            'key' => $idempotencyKey,
            'request_hash' => hash('sha256', json_encode($request->all())),
            'response' => json_encode($responseData),
            'created_at' => now(),
        ]);

        return response()->json($responseData, 200);
    }
}
