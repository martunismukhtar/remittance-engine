# Login API Unit Tests Summary

## Overview
Comprehensive unit tests have been created for the `/api/login` endpoint at `tests/Feature/LoginApiTest.php`.

## Test Coverage

### 1. Success Scenarios (3 tests)
- **test_user_can_login_with_valid_credentials**: Tests successful login with valid email and password
- **test_malaysian_user_can_login**: Tests login with Malaysian user (MY country)
- **test_login_with_special_characters_in_password**: Tests login with special characters in password

### 2. Authentication Failure Tests (2 tests)
- **test_login_fails_with_wrong_password**: Verifies login fails with incorrect password
- **test_login_fails_with_non_existent_user**: Verifies login fails with non-existent user

### 3. Validation Error Tests (5 tests)
- **test_login_fails_without_email**: Tests email is required
- **test_login_fails_without_password**: Tests password is required
- **test_login_fails_with_invalid_email_format**: Tests email format validation
- **test_login_fails_without_both_fields**: Tests both fields required
- **test_login_fails_with_empty_password**: Tests empty password validation
- **test_login_fails_with_empty_email**: Tests empty email validation

### 4. Token Management Tests (2 tests)
- **test_old_tokens_are_deleted_on_login**: Verifies old tokens are deleted on new login
- **test_login_generates_valid_access_token**: Verifies token generation and storage

### 5. Response Structure Tests (3 tests)
- **test_token_type_is_bearer**: Verifies token type is 'Bearer'
- **test_expires_in_is_3600_seconds**: Verifies expiration time is 3600 seconds
- **test_login_response_structure_is_correct**: Verifies complete response structure

### 6. Edge Cases (1 test)
- **test_login_is_case_sensitive_for_email**: Tests email case sensitivity (PostgreSQL is case-sensitive)

## Total Tests: 15

## Key Features of the Tests

1. **Database Isolation**: Uses `RefreshDatabase` trait for clean database state
2. **Token Verification**: Validates Sanctum tokens are created and managed correctly
3. **Comprehensive Assertions**: Tests both HTTP status codes and JSON response structure
4. **Security Verification**: Validates token generation and old token deletion
5. **Database Verification**: Checks that records are properly created/deleted in database tables

## Running the Tests

### Run All Tests
```bash
php artisan test --filter LoginApiTest
```

### Run Specific Test
```bash
php artisan test --filter test_user_can_login_with_valid_credentials
```

### Run with Verbose Output
```bash
php artisan test --filter LoginApiTest --verbose
```

## Test Data Format

The tests expect the following request format:

```json
{
  "email": "test@example.com",
  "password": "Password123"
}
```

## Expected Response (Success)

```json
{
  "success": true,
  "access_token": "1|abcdef123456...",
  "token_type": "Bearer",
  "expires_in": 3600
}
```

## Expected Response (Authentication Failure)

```json
{
  "success": false,
  "message": "Invalid credentials"
}
```

## Expected Response (Validation Error)

```json
{
  "message": "The email field is required.",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

## Key Test Behaviors

### Token Management
- Old tokens are automatically deleted when user logs in again
- New access tokens are created with 60-minute expiration (3600 seconds)
- Tokens are stored in `personal_access_tokens` table

### Security Features
- Passwords are hashed before storage (bcrypt)
- Invalid credentials return 401 status
- Validation errors return 422 status

### Database Interactions
- User records are created during registration tests
- Personal access tokens are managed correctly
- Old tokens are properly cleaned up

## Notes

- All tests use PostgreSQL database (remittance_test)
- Tests are independent and can be run in any order
- Each test cleans up after itself using RefreshDatabase trait
- Laravel Sanctum is used for API authentication
- Token expiration is set to 60 minutes (3600 seconds)

## Related Files

- `app/Http/Controllers/AuthController.php` - Login controller
- `tests/Feature/LoginApiTest.php` - Test file
- `phpunit.xml` - Test configuration (uses PostgreSQL)
