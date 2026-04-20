<?php

namespace App\Http\Controllers;

use App\Models\CurrencyRate;
use App\Services\CircuitBreakerService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CurrencyConversionController extends Controller
{
    private CircuitBreakerService $circuitBreaker;

    public function __construct()
    {
        // Middleware is already applied in routes/api.php, no need to duplicate
        $this->circuitBreaker = new CircuitBreakerService('exchange_rate_api', 5, 1);
    }

    /**
     * Convert currency with retry, circuit breaker, and database fallback
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function convert(Request $request)
    {
        $request->validate([
            'from' => 'required|string|size:3|uppercase',
            'to' => 'required|string|size:3|uppercase',
            'amount' => 'required|numeric|min:0',
        ]);

        $from = $request->input('from');
        $to = $request->input('to');
        $amount = $request->input('amount');
        $cacheKey = "conversion_{$from}_{$to}_{$amount}";

        // Try to get from cache first
        $cachedResult = Cache::get($cacheKey);
        if ($cachedResult) {
            Log::info("Using cached conversion for {$from} to {$to}");
            return response()->json([
                'success' => true,
                'data' => $cachedResult,
                'source' => 'cache',
            ]);
        }

        // Try to get from database as fallback
        $dbRate = CurrencyRate::where('from_currency', $from)
            ->where('to_currency', $to)
            ->first();

        if ($dbRate) {
            // Check if rate is not too old (1 hour)
            $rateAge = now()->diffInMinutes($dbRate->rate_updated_at ?? $dbRate->updated_at);
            if ($rateAge < 60) {
                Log::info("Using database rate for {$from} to {$to}");
                $convertedAmount = $amount * $dbRate->rate;

                $result = [
                    'from_currency' => $from,
                    'to_currency' => $to,
                    'amount' => $amount,
                    'converted_amount' => round($convertedAmount, 2),
                    'rate' => $dbRate->rate,
                    'timestamp' => $dbRate->rate_updated_at ? $dbRate->rate_updated_at->timestamp : null,
                ];

                // Cache for 5 minutes
                Cache::put($cacheKey, $result, 300);

                return response()->json([
                    'success' => true,
                    'data' => $result,
                    'source' => 'database',
                ]);
            }
        }

        // Circuit breaker check
        if ($this->circuitBreaker->isOpen()) {
            // Circuit is open, try database fallback even if rate is old
            if ($dbRate) {
                $convertedAmount = $amount * $dbRate->rate;
                $result = [
                    'from_currency' => $from,
                    'to_currency' => $to,
                    'amount' => $amount,
                    'converted_amount' => round($convertedAmount, 2),
                    'rate' => $dbRate->rate,
                    'timestamp' => $dbRate->rate_updated_at ? $dbRate->rate_updated_at->timestamp : null,
                ];

                return response()->json([
                    'success' => true,
                    'data' => $result,
                    'source' => 'database_fallback',
                    'warning' => 'Using cached rate due to API circuit breaker',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Service temporarily unavailable. Please try again later.',
                'source' => 'circuit_breaker',
            ], 503);
        }

        // Try to call API with retry and backoff
        $apiResult = $this->callApiWithRetry($from, $to, $amount);

        if ($apiResult['success']) {
            // Save to database for future use
            CurrencyRate::updateOrCreate(
                [
                    'from_currency' => $from,
                    'to_currency' => $to,
                ],
                [
                    'rate' => $apiResult['data']['rate'],
                    'rate_updated_at' => now(),
                ]
            );

            // Cache for 5 minutes
            Cache::put($cacheKey, $apiResult['data'], 300);

            $apiResult['source'] = 'api';

            // Record success
            $this->circuitBreaker->recordSuccess();

            return response()->json($apiResult);
        }

        // All attempts failed, try database fallback
        if ($dbRate) {
            $convertedAmount = $amount * $dbRate->rate;
            $result = [
                'from_currency' => $from,
                'to_currency' => $to,
                'amount' => $amount,
                'converted_amount' => round($convertedAmount, 2),
                'rate' => $dbRate->rate,
                'timestamp' => $dbRate->rate_updated_at ? $dbRate->rate_updated_at->timestamp : null,
            ];

            return response()->json([
                'success' => true,
                'data' => $result,
                'source' => 'database_fallback',
                'warning' => 'API call failed, using cached rate',
            ]);
        }

        // No fallback available
        return response()->json([
            'success' => false,
            'message' => $apiResult['message'] ?? 'Failed to convert currency',
            'source' => 'failed',
        ], 500);
    }

    /**
     * Call API with retry logic and exponential backoff
     *
     * @param string $from
     * @param string $to
     * @param float $amount
     * @return array
     */
    private function callApiWithRetry(string $from, string $to, float $amount): array
    {
        $accessKey = env('EXCHANGE_RATE_KEY');

        if (!$accessKey) {
            return [
                'success' => false,
                'message' => 'EXCHANGE_RATE_KEY is not configured',
            ];
        }

        $maxRetries = 3;
        $delays = [0, 500, 1000]; // milliseconds: try 1 immediate, try 2 after 500ms, try 3 after 1s

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                if ($attempt > 1) {
                    $delay = $delays[$attempt - 1];
                    Log::info("Retry attempt {$attempt} for {$from} to {$to}, delaying {$delay}ms");
                    usleep($delay * 1000); // Convert to microseconds
                }

                // Call v6.exchangerate-api.com API
                $url = "https://v6.exchangerate-api.com/v6/$accessKey/pair/$from/$to/$amount";

                $response = Http::timeout(10)->get($url);
                $data = $response->json();

                // Check for API-level errors
                if ($response->successful() && isset($data['result']) && $data['result'] === 'success') {
                    Log::info("Successfully converted {$amount} {$from} to {$to}");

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

                // Handle API-specific errors
                $errorMessage = $data['error-type'] ?? 'Unknown error';
                Log::warning("API attempt {$attempt} failed: {$errorMessage}");

                // Do not retry on certain errors
                if (in_array($errorMessage, ['invalid-key', 'malformed-request', 'unsupported-code'])) {
                    $this->circuitBreaker->recordFailure();
                    return [
                        'success' => false,
                        'message' => $errorMessage,
                    ];
                }

                // Record failure for circuit breaker
                $this->circuitBreaker->recordFailure();

                // If this was the last attempt, return error
                if ($attempt === $maxRetries) {
                    return [
                        'success' => false,
                        'message' => $errorMessage,
                    ];
                }

            } catch (ConnectionException $e) {
                Log::error("Connection error on attempt {$attempt}: " . $e->getMessage());
                $this->circuitBreaker->recordFailure();

                // If this was the last attempt, return error
                if ($attempt === $maxRetries) {
                    return [
                        'success' => false,
                        'message' => 'Failed to connect to currency service after ' . $maxRetries . ' attempts',
                    ];
                }

                // Continue to next retry

            } catch (RequestException $e) {
                $statusCode = $e->response ? $e->response->status() : 0;
                $errorMessage = $e->response ? $e->response->body() : $e->getMessage();

                Log::error("Request error on attempt {$attempt} (HTTP {$statusCode}): {$errorMessage}");
                $this->circuitBreaker->recordFailure();

                // If this was the last attempt, return error
                if ($attempt === $maxRetries) {
                    return [
                        'success' => false,
                        'message' => 'Request failed after ' . $maxRetries . ' attempts',
                    ];
                }

                // Continue to next retry

            } catch (\Exception $e) {
                Log::error("Unexpected error on attempt {$attempt}: " . $e->getMessage());
                $this->circuitBreaker->recordFailure();

                // Do not retry on unexpected errors
                return [
                    'success' => false,
                    'message' => 'Unexpected error occurred',
                ];
            }
        }

        return [
            'success' => false,
            'message' => 'Maximum retry attempts reached',
        ];
    }
}
