<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'transactions';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The "type" of the auto-incrementing ID.
     *
     * @var string
     */
    protected $keyType = 'int';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'reference_id',
        'type',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'reference_id' => 'string',
        'type' => 'string',
        'status' => 'string',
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
     * Get the ledger entries for the transaction.
     */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /**
     * Get the transfer associated with the transaction.
     */
    public function transfer()
    {
        return $this->hasOne(Transfer::class);
    }

    /**
     * Scope a query to only include transactions of a given type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include completed transactions.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include pending transactions.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include failed transactions.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Check if transaction is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if transaction is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if transaction is failed.
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Mark transaction as completed.
     */
    public function markAsCompleted(): bool
    {
        return $this->update(['status' => 'completed']);
    }

    /**
     * Mark transaction as failed.
     */
    public function markAsFailed(): bool
    {
        return $this->update(['status' => 'failed']);
    }

    /**
     * Get total amount for a specific currency.
     */
    public function getTotalByCurrency(string $currency): int
    {
        return $this->ledgerEntries()
            ->where('currency', $currency)
            ->sum('amount');
    }

    /**
     * Get total debit amount.
     */
    public function getTotalDebit(): int
    {
        return $this->ledgerEntries()->debit()->sum('amount');
    }

    /**
     * Get total credit amount.
     */
    public function getTotalCredit(): int
    {
        return $this->ledgerEntries()->credit()->sum('amount');
    }

    /**
     * Get ledger entries grouped by entry type.
     */
    public function getLedgerEntriesByType(): array
    {
        $entries = $this->ledgerEntries->groupBy('entry_type');

        return [
            'debit' => $entries->get('debit', collect()),
            'credit' => $entries->get('credit', collect()),
        ];
    }
}
