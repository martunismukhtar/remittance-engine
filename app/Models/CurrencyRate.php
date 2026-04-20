<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['from_currency', 'to_currency', 'rate', 'rate_updated_at'])]
class CurrencyRate extends Model
{
    /** @use HasFactory<\Database\Factories\CurrencyRateFactory> */
    use HasFactory;

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'rate_updated_at' => 'datetime',
    ];

    /**
     * Get the unique key for caching
     */
    public function getCacheKey(): string
    {
        return "currency_rate_{$this->from_currency}_{$this->to_currency}";
    }
}
