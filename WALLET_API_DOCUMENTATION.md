# Wallet API Documentation

## Overview
The Wallet API provides endpoints for managing user wallets, including creating, viewing, topping up, and deleting wallets.

## Authentication
All wallet endpoints require authentication. Include the Bearer token in the Authorization header:

```
Authorization: Bearer {your_token}
```

---

## API Endpoints

### 1. Get All Wallets

Get all wallets belonging to the authenticated user.

**Endpoint:** `GET /api/wallets`

**Headers:**
```
Authorization: Bearer {token}
```

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 1,
      "currency": "MYR",
      "balance": 1000.50,
      "created_at": "2026-04-20T10:00:00.000000Z",
      "updated_at": "2026-04-20T10:00:00.000000Z"
    },
    {
      "id": 2,
      "user_id": 1,
      "currency": "IDR",
      "balance": 0.00,
      "created_at": "2026-04-20T10:00:00.000000Z",
      "updated_at": "2026-04-20T10:00:00.000000Z"
    }
  ],
  "count": 2
}
```

**Example (cURL):**
```bash
curl -X GET "http://127.0.0.1:8000/api/wallets" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

---

### 2. Create a New Wallet

Create a new wallet for the authenticated user.

**Endpoint:** `POST /api/wallets`

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body:**
```json
{
  "currency": "MYR",
  "initial_balance": 1000.00
}
```

**Parameters:**
- `currency` (required): 3-letter currency code (uppercase). Supported: MYR, IDR, USD, SGD, EUR, GBP, JPY
- `initial_balance` (optional): Initial balance to fund the wallet (default: 0.00)

**Success Response (201):**
```json
{
  "success": true,
  "message": "Wallet created successfully.",
  "data": {
    "id": 1,
    "user_id": 1,
    "currency": "MYR",
    "balance": 1000.00,
    "created_at": "2026-04-20T10:00:00.000000Z",
    "updated_at": "2026-04-20T10:00:00.000000Z"
  }
}
```

**Error - Wallet Already Exists (409):**
```json
{
  "success": false,
  "message": "You already have a MYR wallet with balance 1000.00.",
  "data": {
    "id": 1,
    "user_id": 1,
    "currency": "MYR",
    "balance": 1000.00
  }
}
```

**Error - Unsupported Currency (400):**
```json
{
  "success": false,
  "message": "Currency XXX is not supported.",
  "supported_currencies": ["MYR", "IDR", "USD", "SGD", "EUR", "GBP", "JPY"]
}
```

**Error - Validation (422):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "currency": ["The currency must be 3 characters."],
    "initial_balance": ["The initial balance must be a number."]
  }
}
```

**Example (cURL):**
```bash
curl -X POST "http://127.0.0.1:8000/api/wallets" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "currency": "MYR",
    "initial_balance": 1000.00
  }'
```

---

### 3. Get Specific Wallet

Get details of a specific wallet by ID.

**Endpoint:** `GET /api/wallets/{id}`

**Headers:**
```
Authorization: Bearer {token}
```

**URL Parameters:**
- `id` (required): Wallet ID

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "user_id": 1,
    "currency": "MYR",
    "balance": 1000.50,
    "created_at": "2026-04-20T10:00:00.000000Z",
    "updated_at": "2026-04-20T10:00:00.000000Z"
  }
}
```

**Error - Not Found (404):**
```json
{
  "success": false,
  "message": "Wallet not found."
}
```

**Example (cURL):**
```bash
curl -X GET "http://127.0.0.1:8000/api/wallets/1" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

---

### 4. Top-up Wallet

Add funds to an existing wallet.

**Endpoint:** `POST /api/wallets/{id}/topup`

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**URL Parameters:**
- `id` (required): Wallet ID

**Request Body:**
```json
{
  "amount": 500.00,
  "notes": "Salary deposit"
}
```

**Parameters:**
- `amount` (required): Amount to add (minimum: 0.01)
- `notes` (optional): Description of the top-up (max: 255 characters)

**Success Response (200):**
```json
{
  "success": true,
  "message": "Wallet topped up successfully.",
  "data": {
    "wallet": {
      "id": 1,
      "user_id": 1,
      "currency": "MYR",
      "balance": 1500.50,
      "created_at": "2026-04-20T10:00:00.000000Z",
      "updated_at": "2026-04-20T10:00:00.000000Z"
    },
    "transaction_id": "550e8400-e29b-41d4-a716-446655440001",
    "amount_added": 500.00,
    "new_balance": 1500.50
  }
}
```

**Error - Not Found (404):**
```json
{
  "success": false,
  "message": "Wallet not found."
}
```

**Error - Validation (422):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "amount": ["The amount must be at least 0.01."]
  }
}
```

**Example (cURL):**
```bash
curl -X POST "http://127.0.0.1:8000/api/wallets/1/topup" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 500.00,
    "notes": "Salary deposit"
  }'
```

---

### 5. Delete Wallet

Delete a wallet (only allowed if balance is zero).

**Endpoint:** `DELETE /api/wallets/{id}`

**Headers:**
```
Authorization: Bearer {token}
```

**URL Parameters:**
- `id` (required): Wallet ID

**Success Response (200):**
```json
{
  "success": true,
  "message": "Wallet deleted successfully."
}
```

**Error - Not Found (404):**
```json
{
  "success": false,
  "message": "Wallet not found."
}
```

**Error - Balance Not Zero (400):**
```json
{
  "success": false,
  "message": "Cannot delete wallet with balance. Current balance: 1000.50 MYR. Please transfer or withdraw funds first."
}
```

**Example (cURL):**
```bash
curl -X DELETE "http://127.0.0.1:8000/api/wallets/2" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

---

## Complete Workflow Example

### Step 1: Login
```bash
curl -X POST "http://127.0.0.1:8000/api/login" \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com", "password": "password"}'
```

**Response:**
```json
{
  "success": true,
  "access_token": "1|abc123xyz456def789ghi012jkl345mno678pqr",
  "token_type": "Bearer",
  "expires_in": 3600
}
```

### Step 2: Create MYR Wallet
```bash
curl -X POST "http://127.0.0.1:8000/api/wallets" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr" \
  -H "Content-Type: application/json" \
  -d '{"currency": "MYR", "initial_balance": 1000.00}'
```

### Step 3: Create IDR Wallet
```bash
curl -X POST "http://127.0.0.1:8000/api/wallets" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr" \
  -H "Content-Type: application/json" \
  -d '{"currency": "IDR"}'
```

### Step 4: View All Wallets
```bash
curl -X GET "http://127.0.0.1:8000/api/wallets" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr"
```

### Step 5: Top-up MYR Wallet
```bash
curl -X POST "http://127.0.0.1:8000/api/wallets/1/topup" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr" \
  -H "Content-Type: application/json" \
  -d '{"amount": 500.00, "notes": "Bonus"}'
```

### Step 6: Transfer Money (Now that you have wallets!)
```bash
curl -X POST "http://127.0.0.1:8000/api/transfer/MYR/IDR/100" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{"notes": "Transfer to family"}'
```

---

## Error Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request (validation error, business logic error) |
| 401 | Unauthorized (missing or invalid token) |
| 404 | Not Found (wallet doesn't exist) |
| 409 | Conflict (wallet already exists) |
| 422 | Unprocessable Entity (validation failed) |
| 500 | Internal Server Error |

---

## Security Notes

1. **Authentication Required**: All endpoints require a valid Bearer token
2. **Ownership Check**: Users can only access their own wallets
3. **Balance Protection**: Cannot delete wallets with non-zero balance
4. **Currency Validation**: Only supported currencies are allowed
5. **Ledger Tracking**: All top-ups are recorded in the ledger for audit trail

---

## Supported Currencies

- **MYR** - Malaysian Ringgit
- **IDR** - Indonesian Rupiah
- **USD** - US Dollar
- **SGD** - Singapore Dollar
- **EUR** - Euro
- **GBP** - British Pound
- **JPY** - Japanese Yen

---

## Rate Limiting

Consider implementing rate limiting for wallet creation and top-up endpoints to prevent abuse.

## Testing

Use tools like Postman, Insomnia, or cURL for testing. Remember to:
1. Always include the Authorization header
2. Use fresh tokens (they expire after 1 hour)
3. Generate unique Idempotency-Keys for transfers
4. Handle error responses appropriately

---

## Related Documentation

- [Transfer API Documentation](TRANSFER_API_DOCUMENTATION.md)
- [Sanctum Authentication Guide](SANCTUM_AUTHENTICATION_GUIDE.md)
