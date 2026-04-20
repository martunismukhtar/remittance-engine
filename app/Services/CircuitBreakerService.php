<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CircuitBreakerService
{
    private string $cacheKey;
    private int $failureThreshold;
    private int $timeoutMinutes;

    /**
     * Initialize circuit breaker
     *
     * @param string $serviceKey - Unique identifier for the service
     * @param int $failureThreshold - Number of failures before opening circuit (default: 5)
     * @param int $timeoutMinutes - How long to keep circuit open in minutes (default: 1)
     */
    public function __construct(string $serviceKey, int $failureThreshold = 5, int $timeoutMinutes = 1)
    {
        $this->cacheKey = "circuit_breaker_{$serviceKey}";
        $this->failureThreshold = $failureThreshold;
        $this->timeoutMinutes = $timeoutMinutes;
    }

    /**
     * Check if circuit is open
     */
    public function isOpen(): bool
    {
        $state = Cache::get($this->cacheKey, [
            'failures' => 0,
            'last_failure_time' => null,
            'is_open' => false,
        ]);

        // If circuit is open, check if timeout has passed
        if ($state['is_open']) {
            $minutesSinceLastFailure = now()->diffInMinutes($state['last_failure_time']);

            if ($minutesSinceLastFailure >= $this->timeoutMinutes) {
                // Reset circuit
                Log::info("Circuit breaker closed for {$this->cacheKey}");
                $this->reset();
                return false;
            }

            Log::warning("Circuit breaker is open for {$this->cacheKey}, blocking API call");
            return true;
        }

        return false;
    }

    /**
     * Record a successful call
     */
    public function recordSuccess(): void
    {
        $this->reset();
    }

    /**
     * Record a failed call
     */
    public function recordFailure(): void
    {
        $state = Cache::get($this->cacheKey, [
            'failures' => 0,
            'last_failure_time' => null,
            'is_open' => false,
        ]);

        $state['failures'] = $state['failures'] + 1;
        $state['last_failure_time'] = now()->toDateTimeString();

        // Check if threshold reached
        if ($state['failures'] >= $this->failureThreshold) {
            $state['is_open'] = true;
            Log::error("Circuit breaker opened for {$this->cacheKey} after {$state['failures']} failures");
        }

        Cache::put($this->cacheKey, $state, now()->addMinutes($this->timeoutMinutes));
    }

    /**
     * Reset the circuit breaker state
     */
    private function reset(): void
    {
        Cache::forget($this->cacheKey);
    }

    /**
     * Get current state
     */
    public function getState(): array
    {
        return Cache::get($this->cacheKey, [
            'failures' => 0,
            'last_failure_time' => null,
            'is_open' => false,
        ]);
    }
}
