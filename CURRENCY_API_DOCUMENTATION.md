# Currency Conversion API Documentation

## Overview

This API provides currency conversion between any supported currencies using Exchange Rate API (v6.exchangerate-api.com). You can convert from any currency to any other currency by specifying the currency codes.

## Configuration

Before using this API, make sure to add your Exchange Rate API key to the `.env` file:

```env
EXCHANGE_RATE_KEY=your_exchange_rate_api_key_here
```

You can get your free API key from [exchangerate-api.com](https://www.exchangerate-api.com/).

## API Endpoint

### Convert Currency

**Endpoint:** `GET /api/currency/convert`

**Query Parameters:**
- `from` (required, string, size: 3, uppercase) - Source currency code (e.g., MYR, USD, EUR)
- `to` (required, string, size: 3, uppercase) - Target currency code (e.g., IDR, USD, EUR)
- `amount` (required, numeric, min: 0) - The amount to convert

**Example Request:**
```bash
# Convert 100 MYR to IDR
curl -X GET "http://localhost:8000/api/currency/convert?from=MYR&to=IDR&amount=100"

# Convert 50 USD to EUR
curl -X GET "http://localhost:8000/api/currency/convert?from=USD&to=EUR&amount=50"
```

**Success Response (200):**
```json
{
    "success": true,
    "data": {
        "from_currency": "MYR",
        "to_currency": "IDR",
        "amount": 100,
        "converted_amount": 34567.89,
        "rate": 345.6789,
        "timestamp": 1713292800
    }
}
```

**Error Response (400):** - Invalid parameters
```json
{
    "message": "The from field is required.",
    "errors": {
        "from": [
            "The from field is required."
        ]
    }
}
```

**Error Response (500):** - API key not configured
```json
{
    "success": false,
    "message": "EXCHANGE_RATE_KEY is not configured"
}
```

**Error Response (500):** - Exchange Rate API error
```json
{
    "success": false,
    "message": "invalid-key"
}
```

## Usage Examples

### Using cURL

```bash
# Convert 100 MYR to IDR
curl -X GET "http://localhost:8000/api/currency/convert?from=MYR&to=IDR&amount=100"

# Convert 500.50 MYR to IDR
curl -X GET "http://localhost:8000/api/currency/convert?from=MYR&to=IDR&amount=500.50"

# Convert 100 USD to EUR
curl -X GET "http://localhost:8000/api/currency/convert?from=USD&to=EUR&amount=100"
```

### Using JavaScript/Fetch

```javascript
// Convert 100 MYR to IDR
fetch('http://localhost:8000/api/currency/convert?from=MYR&to=IDR&amount=100')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log(`From: ${data.data.from_currency}`);
            console.log(`To: ${data.data.to_currency}`);
            console.log(`Amount: ${data.data.amount}`);
            console.log(`Converted: ${data.data.converted_amount}`);
            console.log(`Rate: ${data.data.rate}`);
        } else {
            console.error('Conversion failed:', data.message);
        }
    });
```

### Using PHP/Guzzle

```php
use Illuminate\Support\Facades\Http;

$response = Http::get('http://localhost:8000/api/currency/convert', [
    'from' => 'MYR',
    'to' => 'IDR',
    'amount' => 100
]);

$data = $response->json();

if ($data['success']) {
    echo "From: {$data['data']['from_currency']}\n";
    echo "To: {$data['data']['to_currency']}\n";
    echo "Amount: {$data['data']['amount']}\n";
    echo "Converted: {$data['data']['converted_amount']}\n";
    echo "Rate: {$data['data']['rate']}\n";
} else {
    echo "Error: {$data['message']}\n";
}
```

## Response Fields

- `success` (boolean) - Indicates whether conversion was successful
- `data` (object, only present on success)
  - `from_currency` (string) - Source currency code
  - `to_currency` (string) - Target currency code
  - `amount` (number) - Original amount
  - `converted_amount` (number) - Converted amount
  - `rate` (number, nullable) - Exchange rate used for conversion
  - `timestamp` (number, nullable) - Unix timestamp of rate
- `message` (string, only present on error) - Error message

## Error Handling

The API handles various error scenarios:

1. **Validation Errors** - Missing or invalid parameters
2. **Configuration Errors** - Missing API key in environment
3. **API Errors** - Issues with Exchange Rate API service (invalid-key, mal-formed-request, etc.)
4. **Network Errors** - Connection failures

## API Format

This API uses the v6.exchangerate-api.com service with the endpoint format:
```
https://v6.exchangerate-api.com/v6/{API_KEY}/pair/{FROM}/{TO}/{AMOUNT}
```

## Notes

- The API uses Exchange Rate API which provides free tier with generous limits
- Exchange rates are updated hourly by Exchange Rate API
- You can convert between any supported currency codes (3-letter ISO 4217 codes)
- Currency codes must be uppercase and exactly 3 characters
- Minimum amount is 0
- Common currency codes: MYR (Malaysian Ringgit), IDR (Indonesian Rupiah), USD (US Dollar), EUR (Euro), GBP (British Pound), SGD (Singapore Dollar), JPY (Japanese Yen), AUD (Australian Dollar), CAD (Canadian Dollar)
