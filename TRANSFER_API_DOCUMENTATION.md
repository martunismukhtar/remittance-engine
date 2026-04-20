# Transfer API Documentation

## Overview
This API allows authenticated users to transfer money between different currencies, specifically designed for Malaysian Ringgit (MYR) to Indonesian Rupiah (IDR) transfers.

## Authentication
All transfer endpoints require authentication. You must include a valid JWT token in the Authorization header:

```
Authorization: Bearer {your_token}
Idempotency-Key: {unique_uuid}
```

**Important:** The `Idempotency-Key` header is required to prevent duplicate requests. Use a unique UUID for each transfer request. If you send the same key again, the API will return the cached response from the previous request.

## Endpoints

### Transfer Money

**Endpoint:** `POST /api/transfer/{fromCurrency}/{toCurrency}/{amount}`

**Description:** Transfers money from one currency wallet to another currency wallet with automatic currency conversion.

**URL Parameters:**
- `fromCurrency` (string, required): Source currency code (3 characters, e.g., "MYR")
- `toCurrency` (string, required): Target currency code (3 characters, e.g., "IDR")
- `amount` (float, required): Amount to transfer in source currency

**Required Request Headers:**
```
Content-Type: application/json
Authorization: Bearer {your_token}
Idempotency-Key: {unique_uuid}
```

**Optional Request Body (JSON):**
```json
{
  "notes": "Optional notes for this transfer"
}
```

**Example Request:**
```bash
curl -X POST "http://localhost:8000/api/transfer/MYR/IDR/100" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..." \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{"notes": "Transfer for family expenses"}'
```

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Transfer completed successfully.",
  "data": {
    "transaction_reference": "550e8400-e29b-41d4-a716-446655440001",
    "transfer_reference": "TRF-6789ABCDEF",
    "from_currency": "MYR",
    "to_currency": "IDR",
    "from_amount": 100.00,
    "to_amount": 345000.00,
    "fee": 1.00,
    "exchange_rate": 3450.000000,
    "status": "completed",
    "created_at": "2026-04-20T09:14:26.000000Z"
  }
}
```

**Error Responses:**

**400 Bad Request - Invalid currency codes:**
```json
{
  "success": false,
  "message": "Invalid currency codes. Currency codes must be 3 characters."
}
```

**400 Bad Request - Invalid amount:**
```json
{
  "success": false,
  "message": "Amount must be greater than 0."
}
```

**400 Bad Request - Same currency:**
```json
{
  "success": false,
  "message": "Cannot transfer to the same currency."
}
```

**404 Not Found - Source wallet doesn't exist:**
```json
{
  "success": false,
  "message": "You don't have a MYR wallet. Please create one first."
}
```

**400 Bad Request - Insufficient balance:**
```json
{
  "success": false,
  "message": "Insufficient balance. Your MYR wallet has 50.00."
}
```

**500 Internal Server Error - Exchange rate failure:**
```json
{
  "success": false,
  "message": "Failed to get exchange rate. Please try again.",
  "error": "service-unavailable"
}
```

## How It Works

1. **Authentication:** The user must be logged in and have a valid JWT token
2. **Validation:** 
   - Currency codes must be valid 3-character ISO codes
   - Amount must be greater than 0
   - Source and destination currencies must be different
3. **Wallet Check:**
   - Verifies the source wallet exists for the authenticated user
   - Checks if the source wallet has sufficient balance
4. **Exchange Rate:**
   - Fetches real-time exchange rate from ExchangeRate-API
   - Uses the rate to calculate the converted amount
5. **Wallet Operations (Database Transaction):**
   - Deducts the amount from the source wallet
   - Creates the destination wallet if it doesn't exist
   - Adds the converted amount to the destination wallet
6. **Record Keeping:**
   - Creates a transfer record with all details
   - Generates a unique reference number (e.g., TRF-6789ABCDEF)
   - Marks the transfer status as "completed"
7. **Response:** Returns the transfer details including reference number and amounts

## Prerequisites

Before using the transfer API:

1. **User Registration:** Register an account via `POST /api/register`
2. **User Login:** Login to get a JWT token via `POST /api/login`
3. **Source Wallet:** Ensure you have a wallet with the source currency (MYR) and sufficient balance

## Notes

- **Automatic Wallet Creation:** The destination wallet (IDR) will be automatically created if it doesn't exist
- **Transaction Safety:** All operations are wrapped in a database transaction to ensure data consistency
- **Real-time Rates:** Exchange rates are fetched in real-time from the ExchangeRate-API service
- **Unique Reference:** Each transfer gets a unique reference number for tracking
- **Logging:** All transfers are logged for audit purposes

## Example Usage Flow

```bash
# 1. Register
curl -X POST "http://localhost:8000/api/register" \
  -H "Content-Type: application/json" \
  -d '{"name": "John Doe", "email": "john@example.com", "password": "password123"}'

# 2. Login
curl -X POST "http://localhost:8000/api/login" \
  -H "Content-Type: application/json" \
  -d '{"email": "john@example.com", "password": "password123"}'

# Save the token from the response

# 3. Transfer MYR to IDR with Idempotency Key
curl -X POST "http://localhost:8000/api/transfer/MYR/IDR/100" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{"notes": "Transfer untuk keluarga"}'

# 4. If you send the same Idempotency-Key again, you'll get the same response
curl -X POST "http://localhost:8000/api/transfer/MYR/IDR/100" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{"notes": "Transfer untuk keluarga"}'
```

**Important:** Generate a new unique UUID for each transfer request. You can use online UUID generators or tools like:
- JavaScript: `crypto.randomUUID()`
- Python: `import uuid; uuid.uuid4()`
- PHP: `Illuminate\Support\Str::uuid()`
- Online: https://www.uuidgenerator.net/

## Security Considerations

- Always use HTTPS in production
- Never expose your JWT token
- Validate all inputs on the client side as well
- Implement rate limiting to prevent abuse
- Monitor transfer activities for suspicious patterns
