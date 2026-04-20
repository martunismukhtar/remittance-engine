# System Wallets Implementation Guide

## Overview

The `system_wallets` table is the core component of our fintech accounting system. It acts as a **currency bridge** and **liquidity pool**, enabling seamless currency conversions while maintaining proper accounting records.

## What is System Wallets?

System wallets are special wallet accounts owned by the platform that:

1. **Bridge Between Currencies** - Act as an intermediary for currency conversions
2. **Liquidity Pool** - Hold funds in various currencies to facilitate transfers
3. **Accounting Foundation** - Track all platform-level financial movements
4. **Real-World Simulation** - Mimic how real fintech companies manage multi-currency operations

## Database Schema

```php
Schema::create('system_wallets', function (Blueprint $table) {
    $table->id();
    $table->string('currency', 3)->unique();
    $table->bigInteger('balance')->default(0);
});
```

**Note:** No timestamps are stored as system wallets are perpetual accounting entities.

## Initial Liquidity

The system is seeded with initial liquidity for major currencies:

| Currency | Balance | Description |
|----------|---------|-------------|
| IDR | 5,000,000,000 | 5 billion Indonesian Rupiah |
| MYR | 1,000,000 | 1 million Malaysian Ringgit |
| SGD | 500,000 | 500k Singapore Dollars |
| USD | 100,000 | 100k US Dollars |
| EUR | 100,000 | 100k Euros |
| GBP | 80,000 | 80k British Pounds |
| JPY | 15,000,000 | 15 million Japanese Yen |
| CNY | 750,000 | 750k Chinese Yuan |
| THB | 3,500,000 | 3.5 million Thai Baht |
| PHP | 5,500,000 | 5.5 million Philippine Pesos |

## How It Works: Currency Transfer Flow

### Example: User transfers 100 MYR to IDR

**Exchange Rate:** 1 MYR = 3,500 IDR

#### Initial State:
```
User MYR Wallet:  1,000 MYR
User IDR Wallet:  0 IDR
System MYR:       1,000,000 MYR
System IDR:       5,000,000,000 IDR
```

#### Transfer Process:

**Step 1: Lock Wallets**
- Lock user's MYR wallet
- Lock system MYR wallet
- Lock system IDR wallet
- Lock user's IDR wallet (or create it)

**Step 2: Verify Liquidity**
- Check if System IDR wallet has sufficient balance (3,500,000 IDR needed)
- System IDR has 5,000,000,000 IDR ✓

**Step 3: Create Ledger Entries**

1. **Debit User MYR** - 100 MYR (transfer amount)
2. **Debit User MYR** - 1 MYR (fee, assuming 1%)
3. **Credit System MYR** - 100 MYR (liquidity inflow)
4. **Credit System MYR** - 1 MYR (fee revenue)
5. **Debit System IDR** - 353,500 IDR (liquidity outflow: 350,000 + 3,500)
6. **Credit User IDR** - 353,500 IDR (converted amount)

**Step 4: Update Balances**
```
User MYR Wallet:  899 MYR    (1,000 - 100 - 1)
User IDR Wallet:  353,500 IDR (0 + 353,500)
System MYR:       1,000,101 MYR (1,000,000 + 100 + 1)
System IDR:       4,999,646,500 IDR (5,000,000,000 - 353,500)
```

## Accounting Principles

### Double-Entry Bookkeeping

Every transfer creates 6 ledger entries ensuring complete audit trail:

| Entry | Wallet | Type | Amount | Currency | Description |
|-------|--------|------|--------|----------|-------------|
| 1 | User Source | Debit | 100 | MYR | Transfer amount |
| 2 | User Source | Debit | 1 | MYR | Transfer fee |
| 3 | System Source | Credit | 100 | MYR | Liquidity inflow |
| 4 | System Source | Credit | 1 | MYR | Fee revenue |
| 5 | System Target | Debit | 353,500 | IDR | Liquidity outflow |
| 6 | User Dest | Credit | 353,500 | IDR | Converted amount |

### Liquidity Management

**Inflow (Credits):**
- System receives source currency from users
- System collects fees in source currency

**Outflow (Debits):**
- System provides target currency to users
- System loses target currency as liquidity

### Revenue Generation

The platform earns revenue through:
1. **Transfer Fees** - Charged in source currency
2. **FX Spread** - Difference between buy/sell rates (future implementation)

## SystemWallet Model Features

```php
// Check liquidity availability
$wallet->hasSufficientBalance(float $amount): bool

// Get or create wallet for currency
SystemWallet::getOrCreateForCurrency(string $currency): self

// Add funds (credit)
$wallet->credit(float $amount): bool

// Remove funds (debit)
$wallet->debit(float $amount): bool
```

## TransferController Implementation

### Key Features:

1. **Row-Level Locking** - Prevents race conditions
   ```php
   $systemFromWallet = SystemWallet::where('currency', $fromCurrency)
       ->lockForUpdate()
       ->first();
   ```

2. **Liquidity Validation** - Ensures sufficient funds
   ```php
   if (!$systemToWallet->hasSufficientBalance($toAmount)) {
       return response()->json([
           'message' => 'Insufficient liquidity in the system'
       ], 500);
   }
   ```

3. **Comprehensive Ledger** - All 6 entries created atomically
4. **Balance Updates** - All wallets updated in single transaction

## Error Handling

### Insufficient Liquidity
```json
{
  "success": false,
  "message": "Insufficient liquidity in the system for this currency conversion. Please try again later."
}
```

### System Wallets Not Configured
```json
{
  "success": false,
  "message": "System wallets not configured for this currency pair. Please contact support."
}
```

## Monitoring & Rebalancing

### Liquidity Monitoring

Regular monitoring of system wallet balances:

```bash
php artisan tinker --execute="
\App\Models\SystemWallet::all()->each(function(\$w) {
    echo \"{\$w->currency}: {\$w->balance}\n\";
});
"
```

### Rebalancing Strategy

When a system wallet runs low:
1. **Manual Rebalancing** - Admin transfers funds between system wallets
2. **Automatic Rebalancing** - Future: Automated FX trades
3. **External Liquidity** - Future: Connect to banking partners

## Security Considerations

1. **Row Locking** - Prevents concurrent transfer conflicts
2. **Transaction Integrity** - All operations in single DB transaction
3. **Audit Trail** - Every movement recorded in ledger_entries
4. **Fee Validation** - Fees only credited to system wallets
5. **Liquidity Checks** - Prevents negative system balances

## Future Enhancements

1. **Automatic Rebalancing** - AI-driven liquidity management
2. **Multi-tier Fees** - Different rates for different volumes
3. **External Liquidity Providers** - Connect to banking APIs
4. **Real-time Liquidity Dashboard** - Admin monitoring panel
5. **Liquidity Pools per User Tier** - VIP vs regular users
6. **Dynamic Fee Calculation** - Based on liquidity levels
7. **Hedging Integration** - Minimize FX risk exposure

## Testing

### Manual Transfer Test

```bash
# Create user wallets
php artisan tinker --execute="
\$user = \App\Models\User::first();
\App\Models\Wallet::firstOrCreate(
    ['user_id' => \$user->id, 'currency' => 'MYR'],
    ['balance' => 1000]
);
\App\Models\Wallet::firstOrCreate(
    ['user_id' => \$user->id, 'currency' => 'IDR'],
    ['balance' => 0]
);
"

# Make transfer via API
curl -X POST http://localhost:8000/api/transfer/MYR/IDR/100 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Idempotency-Key: unique-key-123"

# Check balances
php artisan tinker --execute="
\$user = \App\Models\User::first();
\$user->wallets->each(function(\$w) {
    echo \"{\$w->currency}: {\$w->balance}\n\";
});
"
```

## Conclusion

The system_wallets implementation provides a robust, real-world fintech accounting foundation that:

✓ **Bridges currencies** seamlessly  
✓ **Manages liquidity** efficiently  
✓ **Maintains audit trails** completely  
✓ **Generates revenue** sustainably  
✓ **Scales** with business growth  

This architecture mirrors how major remittance platforms (Wise, PayPal, Revolut) handle currency conversions internally.
