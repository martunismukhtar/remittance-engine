# Models Documentation

## Overview

This document provides detailed information about all models in the Lara Remittance system, including their relationships, methods, and usage examples.

---

## Transaction Model

### Purpose
The `Transaction` model represents the parent/root record for all financial activities in the system. It serves as the central tracking mechanism for transfers, top-ups, withdrawals, and other operations.

### Database Schema
```php
Schema::create('transactions', function (Blueprint $table) {
    $table->id();
    $table->uuid('reference_id')->unique();
    $table->string('type', 50); // transfer, topup, withdrawal
    $table->string('status', 20); // pending, completed, failed
    $table->timestamp('created_at')->useCurrent();
});
```

### Relationships
```php
// Get all ledger entries for this transaction
$transaction->ledgerEntries()

// Get the associated transfer (if applicable)
$transaction->transfer()
```

### Methods

#### Status Checking
```php
// Check if transaction is completed
$transaction->isCompleted(): bool

// Check if transaction is pending
$transaction->isPending(): bool

// Check if transaction is failed
$transaction->isFailed(): bool
```

#### Status Management
```php
// Mark transaction as completed
$transaction->markAsCompleted(): bool

// Mark transaction as failed
$transaction->markAsFailed(): bool
```

#### Financial Calculations
```php
// Get total amount for a specific currency
$transaction->getTotalByCurrency('MYR'): int

// Get total debit amount
$transaction->getTotalDebit(): int

// Get total credit amount
$transaction->getTotalCredit(): int

// Get ledger entries grouped by type
$transaction->getLedgerEntriesByType(): array
// Returns: ['debit' => Collection, 'credit' => Collection]
```

#### Scopes
```php
// Filter by transaction type
Transaction::ofType('transfer')->get()

// Get only completed transactions
Transaction::completed()->get()

// Get only pending transactions
Transaction::pending()->get()

// Get only failed transactions
Transaction::failed()->get()
```

### Usage Example
```php
// Create a new transaction
$transaction = Transaction::create([
    'reference_id' => Str::uuid(),
    'type' => 'transfer',
    'status' => 'pending',
]);

// Mark as completed
$transaction->markAsCompleted();

// Get financial summary
$summary = [
    'debit_total' => $transaction->getTotalDebit(),
    'credit_total' => $transaction->getTotalCredit(),
    'entries_by_type' => $transaction->getLedgerEntriesByType(),
];
```

---

## Transfer Model

### Purpose
The `Transfer` model represents the business logic layer for currency transfers between users. It stores transfer-specific details and links to the parent transaction.

### Database Schema
```php
Schema::create('transfers', function (Blueprint $table) {
    $table->id();
    $table->foreignId('transaction_id')->constrained('transactions');
    $table->foreignId('sender_id')->constrained('users');
    $table->foreignId('receiver_id')->constrained('users');
    $table->string('from_currency', 3);
    $table->string('to_currency', 3);
    $table->decimal('amount', 20, 2); // sender amount
    $table->decimal('converted_amount', 20, 2); // receiver amount
    $table->decimal('fx_rate', 18, 6);
    $table->decimal('fee', 20, 2);
    $table->string('status', 20); // pending, completed, failed
    $table->timestamp('created_at')->useCurrent();
});
```

### Relationships
```php
// Get the parent transaction
$transfer->transaction()

// Get the sender (user)
$transfer->sender()

// Get the receiver (user)
$transfer->receiver()
```

### Methods

#### Status Checking
```php
// Check if transfer is completed
$transfer->isCompleted(): bool

// Check if transfer is pending
$transfer->isPending(): bool

// Check if transfer is failed
$transfer->isFailed(): bool
```

#### Status Management
```php
// Mark transfer as completed
$transfer->markAsCompleted(): bool

// Mark transfer as failed
$transfer->markAsFailed(): bool
```

#### Utilities
```php
// Generate unique reference number
Transfer::generateReference(): string
// Returns: 'TRF-65ABC123DEF'

// Get formatted amount with currency
$transfer->getFormattedFromAmount(): string
// Returns: '100.00 MYR'

// Get formatted converted amount with currency
$transfer->getFormattedToAmount(): string
// Returns: '350000.00 IDR'
```

#### Scopes
```php
// Get only completed transfers
Transfer::completed()->get()

// Get only pending transfers
Transfer::pending()->get()

// Get only failed transfers
Transfer::failed()->get()
```

### Usage Example
```php
// Create a new transfer
$transfer = Transfer::create([
    'transaction_id' => $transaction->id,
    'sender_id' => $sender->id,
    'receiver_id' => $receiver->id,
    'from_currency' => 'MYR',
    'to_currency' => 'IDR',
    'amount' => 100.00,
    'converted_amount' => 350000.00,
    'fx_rate' => 3500.00,
    'fee' => 1.00,
    'status' => 'pending',
]);

// Get transfer with all relationships
$transfer = Transfer::with(['transaction', 'sender', 'receiver'])->find(1);

// Display transfer details
echo "Transfer: {$transfer->getFormattedFromAmount()} to {$transfer->getFormattedToAmount()}";
echo "Sender: {$transfer->sender->name}";
echo "Receiver: {$transfer->receiver->name}";
```

---

## LedgerEntry Model

### Purpose
The `LedgerEntry` model represents individual financial movements (debits and credits) that form the complete audit trail for all transactions. This is the source of truth for accounting.

### Database Schema
```php
Schema::create('ledger_entries', function (Blueprint $table) {
    $table->id();
    $table->foreignId('transaction_id')->constrained('transactions');
    $table->foreignId('wallet_id')->constrained('wallets');
    $table->string('entry_type', 10); // debit / credit
    $table->bigInteger('amount');
    $table->string('currency', 3);
    $table->timestamp('created_at')->useCurrent();
});
```

### Relationships
```php
// Get the parent transaction
$ledgerEntry->transaction()

// Get the associated wallet
$ledgerEntry->wallet()
```

### Methods

#### Entry Type Checking
```php
// Check if this is a credit entry
$ledgerEntry->isCredit(): bool

// Check if this is a debit entry
$ledgerEntry->isDebit(): bool
```

#### Scopes
```php
// Get only credit entries
LedgerEntry::credit()->get()

// Get only debit entries
LedgerEntry::debit()->get()
```

### Usage Example
```php
// Create ledger entries for a transfer
LedgerEntry::create([
    'transaction_id' => $transaction->id,
    'wallet_id' => $sourceWallet->id,
    'entry_type' => 'debit',
    'amount' => 100,
    'currency' => 'MYR',
]);

LedgerEntry::create([
    'transaction_id' => $transaction->id,
    'wallet_id' => $destWallet->id,
    'entry_type' => 'credit',
    'amount' => 350000,
    'currency' => 'IDR',
]);

// Get all debits and credits for a transaction
$debits = $transaction->ledgerEntries()->debit()->get();
$credits = $transaction->ledgerEntries()->credit()->get();
```

---

## SystemWallet Model

### Purpose
The `SystemWallet` model represents platform-owned wallets that act as currency bridges and liquidity pools for facilitating transfers between different currencies.

### Database Schema
```php
Schema::create('system_wallets', function (Blueprint $table) {
    $table->id();
    $table->string('currency', 3)->unique();
    $table->bigInteger('balance')->default(0);
});
```

### Methods

#### Balance Management
```php
// Check if wallet has sufficient balance
$wallet->hasSufficientBalance(float $amount): bool

// Add funds to wallet (credit)
$wallet->credit(float $amount): bool

// Remove funds from wallet (debit)
$wallet->debit(float $amount): bool
```

#### Static Methods
```php
// Get or create wallet for a currency
SystemWallet::getOrCreateForCurrency(string $currency): self
```

### Usage Example
```php
// Get system wallet for MYR
$myrWallet = SystemWallet::where('currency', 'MYR')->first();

// Check liquidity
if ($myrWallet->hasSufficientBalance(100000)) {
    echo "Sufficient liquidity available";
}

// Credit wallet (add funds)
$myrWallet->credit(1000);

// Debit wallet (remove funds)
if ($myrWallet->debit(500)) {
    echo "Funds removed successfully";
}

// Get or create wallet
$usdWallet = SystemWallet::getOrCreateForCurrency('USD');
```

---

## Wallet Model

### Purpose
The `Wallet` model represents user-owned wallets for holding balances in different currencies.

### Key Methods
```php
// Check if wallet has sufficient balance
$wallet->hasSufficientBalance(float $amount): bool
```

---

## Model Relationships Diagram

```
Transaction (Parent)
├── Has Many → LedgerEntry
└── Has One → Transfer
    ├── BelongsTo → Transaction (back reference)
    ├── BelongsTo → User (sender)
    └── BelongsTo → User (receiver)

LedgerEntry
├── BelongsTo → Transaction
└── BelongsTo → Wallet

Wallet
├── BelongsTo → User
└── Has Many → LedgerEntry
```

---

## Complete Transfer Flow Example

```php
// 1. Create parent transaction
$transaction = Transaction::create([
    'reference_id' => Str::uuid(),
    'type' => 'transfer',
    'status' => 'pending',
]);

// 2. Create transfer record
$transfer = Transfer::create([
    'transaction_id' => $transaction->id,
    'sender_id' => $sender->id,
    'receiver_id' => $receiver->id,
    'from_currency' => 'MYR',
    'to_currency' => 'IDR',
    'amount' => 100.00,
    'converted_amount' => 350000.00,
    'fx_rate' => 3500.00,
    'fee' => 1.00,
    'status' => 'pending',
]);

// 3. Create ledger entries (6 entries total)
LedgerEntry::create([
    'transaction_id' => $transaction->id,
    'wallet_id' => $sourceWallet->id,
    'entry_type' => 'debit',
    'amount' => 100,
    'currency' => 'MYR',
]);

LedgerEntry::create([
    'transaction_id' => $transaction->id,
    'wallet_id' => $sourceWallet->id,
    'entry_type' => 'debit',
    'amount' => 1,
    'currency' => 'MYR',
]);

LedgerEntry::create([
    'transaction_id' => $transaction->id,
    'wallet_id' => $systemFromWallet->id,
    'entry_type' => 'credit',
    'amount' => 100,
    'currency' => 'MYR',
]);

LedgerEntry::create([
    'transaction_id' => $transaction->id,
    'wallet_id' => $systemFromWallet->id,
    'entry_type' => 'credit',
    'amount' => 1,
    'currency' => 'MYR',
]);

LedgerEntry::create([
    'transaction_id' => $transaction->id,
    'wallet_id' => $systemToWallet->id,
    'entry_type' => 'debit',
    'amount' => 353500,
    'currency' => 'IDR',
]);

LedgerEntry::create([
    'transaction_id' => $transaction->id,
    'wallet_id' => $destWallet->id,
    'entry_type' => 'credit',
    'amount' => 353500,
    'currency' => 'IDR',
]);

// 4. Update wallet balances
$sourceWallet->balance -= 101;
$sourceWallet->save();

$destWallet->balance += 353500;
$destWallet->save();

$systemFromWallet->balance += 101;
$systemFromWallet->save();

$systemToWallet->balance -= 353500;
$systemToWallet->save();

// 5. Mark as completed
$transaction->markAsCompleted();
$transfer->markAsCompleted();
```

---

## Best Practices

1. **Always use transactions** when creating multiple ledger entries
2. **Lock wallets** with `lockForUpdate()` to prevent race conditions
3. **Validate liquidity** before processing transfers
4. **Use relationships** for clean, readable code
5. **Leverage scopes** for common queries
6. **Check balances** before debiting
7. **Mark status** updates at the end of successful operations

---

## Testing Models

```bash
# Test Transaction model
php artisan tinker --execute="
\$tx = \App\Models\Transaction::first();
echo 'Transaction: ' . \$tx->reference_id . '\n';
echo 'Status: ' . \$tx->status . '\n';
echo 'Ledger Count: ' . \$tx->ledgerEntries()->count() . '\n';
"

# Test Transfer model
php artisan tinker --execute="
\$transfer = \App\Models\Transfer::first();
echo 'From: ' . \$transfer->from_currency . '\n';
echo 'To: ' . \$transfer->to_currency . '\n';
echo 'Amount: ' . \$transfer->getFormattedFromAmount() . '\n';
"

# Test LedgerEntry model
php artisan tinker --execute="
\$entry = \App\Models\LedgerEntry::first();
echo 'Type: ' . \$entry->entry_type . '\n';
echo 'Is Credit: ' . (\$entry->isCredit() ? 'Yes' : 'No') . '\n';
"
```

---

## Summary

The models provide a solid foundation for:
- ✅ Complete audit trails
- ✅ Proper financial accounting
- ✅ Currency conversion management
- ✅ Liquidity tracking
- ✅ Status management
- ✅ Relationship mapping
- ✅ Clean, readable code
