# Laravel Sanctum Authentication Guide

## Overview
This application uses **Laravel Sanctum** for API authentication. Sanctum provides a simple, lightweight authentication system for SPAs (Single Page Applications), mobile applications, and simple token-based APIs.

## Current Configuration
- **Authentication Guard**: `api` (uses Sanctum driver)
- **User Provider**: `users`
- **Token Storage**: Database (`personal_access_tokens` table)

## How Sanctum Authentication Works

### 1. User Login & Token Generation
When a user logs in, Sanctum generates a **Personal Access Token** that can be used for API requests.

### 2. Sending the Token
The token must be sent in the `Authorization` header with the `Bearer` prefix.

---

## Complete Authentication Flow

### Step 1: Register a User

```bash
curl -X POST "http://127.0.0.1:8000/api/register" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123"
  }'
```

**Response:**
```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    }
  }
}
```

### Step 2: Login to Get Token

```bash
curl -X POST "http://127.0.0.1:8000/api/login" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

**Response (with Sanctum Token):**
```json
{
  "success": true,
  "data": {
    "token": "1|abc123xyz456def789ghi012jkl345mno678pqr",
    "type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    }
  }
}
```

**Important:** Save the token! You'll need it for all authenticated requests.

---

## Making Authenticated Requests

### Required Header
```
Authorization: Bearer {your_token}
```

### Example 1: Currency Conversion (GET)

```bash
curl -X GET "http://127.0.0.1:8000/api/currency/convert?amount=100&from=MYR&to=IDR" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr"
```

**Response:**
```json
{
  "success": true,
  "data": {
    "from_currency": "MYR",
    "to_currency": "IDR",
    "amount": 100,
    "converted_amount": 345000.00,
    "rate": 3450.00,
    "timestamp": 1713616800
  },
  "source": "api"
}
```

### Example 2: Transfer Money (POST)

```bash
curl -X POST "http://127.0.0.1:8000/api/transfer/MYR/IDR/100" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{
    "notes": "Transfer untuk keluarga"
  }'
```

**Response:**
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

### Example 3: Get Current User Info

```bash
curl -X GET "http://127.0.0.1:8000/api/me" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr"
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "email_verified_at": null,
    "created_at": "2026-04-20T10:00:00.000000Z",
    "updated_at": "2026-04-20T10:00:00.000000Z"
  }
}
```

---

## What Happens Without Token?

If you try to access protected endpoints without a token:

```bash
curl -X GET "http://127.0.0.1:8000/api/me"
```

**Response (401 Unauthorized):**
```json
{
  "message": "Unauthenticated."
}
```

---

## JavaScript/Fetch API Example

```javascript
// Login and store token
async function login() {
  const response = await fetch('http://127.0.0.1:8000/api/login', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      email: 'john@example.com',
      password: 'password123'
    })
  });

  const data = await response.json();
  const token = data.data.token;
  
  // Store token for future requests
  localStorage.setItem('authToken', token);
  
  return token;
}

// Make authenticated request
async function makeAuthenticatedRequest(token) {
  const response = await fetch(
    'http://127.0.0.1:8000/api/currency/convert?amount=100&from=MYR&to=IDR',
    {
      headers: {
        'Authorization': `Bearer ${token}`
      }
    }
  );

  const data = await response.json();
  console.log(data);
}

// Usage
login().then(token => {
  makeAuthenticatedRequest(token);
});
```

---

## Python/Requests Example

```python
import requests
import json

# Login to get token
def login():
    response = requests.post(
        'http://127.0.0.1:8000/api/login',
        headers={'Content-Type': 'application/json'},
        json={
            'email': 'john@example.com',
            'password': 'password123'
        }
    )
    
    data = response.json()
    token = data['data']['token']
    return token

# Make authenticated request
def convert_currency(token):
    headers = {
        'Authorization': f'Bearer {token}'
    }
    
    params = {
        'amount': 100,
        'from': 'MYR',
        'to': 'IDR'
    }
    
    response = requests.get(
        'http://127.0.0.1:8000/api/currency/convert',
        headers=headers,
        params=params
    )
    
    print(response.json())

# Usage
token = login()
convert_currency(token)
```

---

## Token Management

### Refresh Token
If needed, you can refresh your token:

```bash
curl -X POST "http://127.0.0.1:8000/api/refresh" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr"
```

### Logout (Revoke Token)
When done, revoke the token:

```bash
curl -X POST "http://127.0.0.1:8000/api/logout" \
  -H "Authorization: Bearer 1|abc123xyz456def789ghi012jkl345mno678pqr"
```

---

## Security Best Practices

1. **Use HTTPS** in production
2. **Store tokens securely** (httpOnly cookies, secure storage)
3. **Never expose tokens** in client-side code (use environment variables)
4. **Implement token expiration** (already configured)
5. **Rate limit authentication endpoints** to prevent brute force
6. **Logout properly** to revoke tokens

---

## Common Issues & Solutions

### Issue: "Unauthenticated" Error
**Cause:** Missing or invalid token  
**Solution:** Ensure `Authorization: Bearer {token}` header is present and valid

### Issue: "Token has expired"
**Cause:** Token expiration (default: 1 hour)  
**Solution:** Login again to get a new token

### Issue: "CSRF token mismatch"
**Cause:** Trying to use session auth with token auth  
**Solution:** Use `Authorization: Bearer` header instead of cookies

---

## Summary

✅ **Authentication Method**: Laravel Sanctum  
✅ **Token Type**: Bearer Token  
✅ **Header Format**: `Authorization: Bearer {token}`  
✅ **Token Source**: Login endpoint (`/api/login`)  
✅ **Token Storage**: Database (`personal_access_tokens` table)  
✅ **Default Expiration**: 1 hour (configurable)  

### Quick Reference

| Action | Method | Endpoint | Auth Required |
|---------|--------|-----------|---------------|
| Register | POST | `/api/register` | ❌ No |
| Login | POST | `/api/login` | ❌ No |
| Refresh | POST | `/api/refresh` | ✅ Yes |
| Logout | POST | `/api/logout` | ✅ Yes |
| Get User | GET | `/api/me` | ✅ Yes |
| Convert | GET | `/api/currency/convert` | ✅ Yes |
| Transfer | POST | `/api/transfer/{from}/{to}/{amount}` | ✅ Yes |

---

## Need Help?

- Laravel Sanctum Docs: https://laravel.com/docs/sanctum
- Project docs: See `TRANSFER_API_DOCUMENTATION.md`
- Support: Check Laravel logs in `storage/logs/`
