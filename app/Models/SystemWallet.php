<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemWallet extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'system_wallets';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'currency',
        'balance',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'balance' => 'integer',
    ];

    /**
     * Check if the system wallet has sufficient balance
     *
     * @param float $amount
     * @return bool
     */
    public function hasSufficientBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }

    /**
     * Get or create a system wallet for a specific currency
     *
     * @param string $currency
     * @return SystemWallet
     */
    public static function getOrCreateForCurrency(string $currency): self
    {
        return self::firstOrCreate(
            ['currency' => $currency],
            ['balance' => 0]
        );
    }

    /**
     * Add amount to system wallet balance
     *
     * @param float $amount
     * @return bool
     */
    public function credit(float $amount): bool
    {
        $this->balance += $amount;
        return $this->save();
    }

    /**
     * Subtract amount from system wallet balance
     *
     * @param float $amount
     * @return bool
     */
    public function debit(float $amount): bool
    {
        if (!$this->hasSufficientBalance($amount)) {
            return false;
        }

        $this->balance -= $amount;
        return $this->save();
    }
}
