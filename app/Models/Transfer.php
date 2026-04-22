<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transfer extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'transfers';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'transaction_id',
        'sender_id',
        'receiver_id',
        'from_currency',
        'to_currency',
        'amount',
        'converted_amount',
        'fx_rate',
        'fee',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'converted_amount' => 'decimal:2',
        'fx_rate' => 'decimal:6',
        'fee' => 'decimal:2',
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
     * Get the transaction that owns the transfer.
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Get the sender (user) who initiated the transfer.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Get the receiver (user) who received the transfer.
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    /**
     * Scope a query to only include completed transfers.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include pending transfers.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include failed transfers.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Check if transfer is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if transfer is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if transfer is failed.
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Mark transfer as completed.
     */
    public function markAsCompleted(): bool
    {
        return $this->update(['status' => 'completed']);
    }

    /**
     * Mark transfer as failed.
     */
    public function markAsFailed(): bool
    {
        return $this->update(['status' => 'failed']);
    }

    /**
     * Generate unique reference number.
     */
    public static function generateReference(): string
    {
        return 'TRF-' . strtoupper(uniqid());
    }

    /**
     * Get formatted amount with currency.
     */
    public function getFormattedFromAmount(): string
    {
        return number_format($this->amount, 2) . ' ' . $this->from_currency;
    }

    /**
     * Get formatted converted amount with currency.
     */
    public function getFormattedToAmount(): string
    {
        return number_format($this->converted_amount, 2) . ' ' . $this->to_currency;
    }
}
