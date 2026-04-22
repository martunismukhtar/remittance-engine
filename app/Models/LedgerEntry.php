<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LedgerEntry extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ledger_entries';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'transaction_id',
        'system_wallet_id',
        'wallet_id',
        'entry_type',
        'amount',
        'currency',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * Indicates if the model should be timestamped.
     * Note: The table has created_at but no updated_at
     *
     * @var bool
     */
    const UPDATED_AT = null;

    /**
     * Get the transaction that owns the ledger entry.
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Get the wallet that owns the ledger entry.
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Scope a query to only include credit entries.
     */
    public function scopeCredit($query)
    {
        return $query->where('entry_type', 'credit');
    }

    /**
     * Scope a query to only include debit entries.
     */
    public function scopeDebit($query)
    {
        return $query->where('entry_type', 'debit');
    }

    /**
     * Check if this is a credit entry.
     */
    public function isCredit(): bool
    {
        return $this->entry_type === 'credit';
    }

    /**
     * Check if this is a debit entry.
     */
    public function isDebit(): bool
    {
        return $this->entry_type === 'debit';
    }
}
