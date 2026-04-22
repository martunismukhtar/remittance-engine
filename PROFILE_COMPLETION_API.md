# Profile Completion API Documentation

## Overview

After registration, users are required to complete their profile by providing:
1. Phone number (stored in `users` table)
2. User profile information (stored in `user_profiles` table)
3. Bank account information (stored in `bank_accounts` table)

## API Endpoints

### 1. Complete User Profile

**Endpoint:** `POST /api/profile/complete`  
**Authentication:** Required (Bearer Token)  
**Description:** Completes the user profile with phone number, user profile, and bank account information.

#### Request Body

```json
{
  "phone_number": "6281234567890",
  "full_name": "John Doe",
  "date_of_birth": "1990-01-15",
  "address": "Jl. Sudirman No. 123, Jakarta",
  "country": "ID",
  "id_type": "KTP",
  "id_number": "3175000000000001",
  "bank_full_name": "John Doe",
  "bank_date_of_birth": "1990-01-15",
  "bank_address": "Jl. Sudirman No. 123, Jakarta",
  "bank_country": "ID",
  "bank_id_type": "KTP",
  "bank_id_number": "3175000000000001"
}
```

#### Request Parameters

| Parameter | Type | Required | Validation | Description |
|-----------|------|----------|------------|-------------|
| phone_number | string | Yes | min:10, max:20 | User's phone number |
| full_name | string | Yes | max:255 | User's full name for profile |
| date_of_birth | string | Yes | date, before:today | User's date of birth (YYYY-MM-DD) |
| address | string | Yes | - | User's address |
| country | string | Yes | size:2 | Country code (2 letters, e.g., ID, US) |
| id_type | string | Yes | in:KTP,passport | Type of ID document |
| id_number | string | Yes | max:255 | ID document number |
| bank_full_name | string | Yes | max:255 | Bank account holder's full name |
| bank_date_of_birth | string | Yes | date, before:today | Bank account holder's DOB (YYYY-MM-DD) |
| bank_address | string | Yes | - | Bank account holder's address |
| bank_country | string | Yes | size:2 | Bank account country code |
| bank_id_type | string | Yes | in:KTP,passport | Bank account ID type |
| bank_id_number | string | Yes | max:255, different:id_number | Bank account ID number (must be different from profile ID) |

#### Success Response (200 OK)

```json
{
  "message": "Profile completed successfully",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "country": "ID",
    "phone_number": "6281234567890",
    "email_verified_at": "2024-01-15T10:00:00.000000Z",
    "created_at": "2024-01-15T10:00:00.000000Z",
    "updated_at": "2024-01-15T10:05:00.000000Z",
    "user_profile": {
      "id": 1,
      "user_id": 1,
      "full_name": "John Doe",
      "date_of_birth": "1990-01-15",
      "address": "Jl. Sudirman No. 123, Jakarta",
      "country": "ID",
      "id_type": "KTP",
      "id_number": "3175000000000001",
      "created_at": "2024-01-15T10:05:00.000000Z",
      "updated_at": "2024-01-15T10:05:00.000000Z"
    },
    "bank_accounts": [
      {
        "id": 1,
        "user_id": 1,
        "full_name": "John Doe",
        "date_of_birth": "1990-01-15",
        "address": "Jl. Sudirman No. 123, Jakarta",
        "country": "ID",
        "id_type": "KTP",
        "id_number": "3175000000000001",
        "created_at": "2024-01-15T10:05:00.000000Z",
        "updated_at": "2024-01-15T10:05:00.000000Z"
      }
    ]
  }
}
```

#### Error Responses

**422 Unprocessable Entity (Validation Error)**
```json
{
  "message": "The phone number field is required.",
  "errors": {
    "phone_number": [
      "The phone number field is required."
    ]
  }
}
```

**500 Internal Server Error**
```json
{
  "message": "Failed to complete profile",
  "error": "Error details..."
}
```

**200 OK (Profile Already Completed)**
```json
{
  "message": "Profile has already been completed",
  "user": {
    // Same structure as success response
  }
}
```

### 2. Get Profile Status

**Endpoint:** `GET /api/profile/status`  
**Authentication:** Required (Bearer Token)  
**Description:** Get the current status of user profile completion.

#### Success Response (200 OK)

**Profile Not Completed:**
```json
{
  "status": {
    "phone_number": false,
    "user_profile": false,
    "bank_account": false,
    "completed": false
  }
}
```

**Profile Completed:**
```json
{
  "status": {
    "phone_number": true,
    "user_profile": true,
    "bank_account": true,
    "completed": true,
    "user": {
      // Full user data with profile and bank accounts
    }
  }
}
```

**Partially Completed:**
```json
{
  "status": {
    "phone_number": true,
    "user_profile": true,
    "bank_account": false,
    "completed": false
  }
}
```

## Database Schema

### users table
- `phone_number` (string, nullable) - Added for profile completion

### user_profiles table
- `id` (bigserial, primary key)
- `user_id` (bigint, foreign key to users)
- `full_name` (varchar 255, not null)
- `date_of_birth` (date, not null)
- `address` (text, not null)
- `country` (varchar 2, not null)
- `id_type` (varchar 255, not null, check: KTP or passport)
- `id_number` (varchar 255, not null, unique)
- `created_at` (timestamp)
- `updated_at` (timestamp)

### bank_accounts table
- `id` (bigserial, primary key)
- `user_id` (bigint, foreign key to users)
- `full_name` (varchar 255, not null)
- `date_of_birth` (date, not null)
- `address` (text, not null)
- `country` (varchar 2, not null)
- `id_type` (varchar 255, not null, check: KTP or passport)
- `id_number` (varchar 255, not null, unique)
- `created_at` (timestamp)
- `updated_at` (timestamp)

## Usage Examples

### Example 1: Complete Profile (cURL)

```bash
curl -X POST http://localhost:8000/api/profile/complete \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "phone_number": "6281234567890",
    "full_name": "John Doe",
    "date_of_birth": "1990-01-15",
    "address": "Jl. Sudirman No. 123, Jakarta",
    "country": "ID",
    "id_type": "KTP",
    "id_number": "3175000000000001",
    "bank_full_name": "John Doe",
    "bank_date_of_birth": "1990-01-15",
    "bank_address": "Jl. Sudirman No. 123, Jakarta",
    "bank_country": "ID",
    "bank_id_type": "KTP",
    "bank_id_number": "3175000000000001"
  }'
```

### Example 2: Check Profile Status (cURL)

```bash
curl -X GET http://localhost:8000/api/profile/status \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

## Validation Rules

### ID Types
- `KTP`: Indonesian National ID Card
- `passport`: International Passport

### Country Codes
- Must be ISO 3166-1 alpha-2 codes (2 letters)
- Example: ID (Indonesia), US (United States), SG (Singapore)

### Date Format
- Date of birth must be in format: `YYYY-MM-DD`
- Must be a date in the past (before today)

## Security Notes

1. All endpoints require authentication via Bearer token
2. Phone number must be between 10-20 characters
3. ID numbers must be unique across the system
4. Bank account ID number must be different from profile ID number
5. All profile completion operations are wrapped in database transactions
6. Foreign key constraints ensure data integrity
7. Cascade delete is enabled for user-related data

## Error Handling

The API uses standard HTTP status codes:

- `200` - Success
- `401` - Unauthorized (invalid or missing token)
- `422` - Validation error (invalid input data)
- `500` - Internal server error

## Models

### User Model
- `phone_number` - Phone number attribute
- `userProfile()` - Relationship to UserProfile
- `bankAccounts()` - Relationship to BankAccount
- `hasCompletedProfile()` - Check if profile is complete

### UserProfile Model
- `user()` - Relationship to User

### BankAccount Model
- `user()` - Relationship to User
