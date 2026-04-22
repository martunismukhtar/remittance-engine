# Register API Unit Tests Summary

## Overview
Comprehensive unit tests have been created for the `/api/register` endpoint at `tests/Feature/RegisterApiTest.php`.

## Test Coverage

### 1. Success Scenarios (2 tests)
- **test_user_can_register_with_valid_data**: Tests successful registration with all required fields
- **test_user_can_register_with_malaysia_country**: Tests registration with MY country code

### 2. Validation Error Tests (10 tests)
- **test_registration_fails_without_name**: Validates name is required
- **test_registration_fails_without_email**: Validates email is required
- **test_registration_fails_without_password**: Validates password is required
- **test_registration_fails_without_country**: Validates country is required
- **test_registration_fails_with_invalid_email**: Tests email format validation
- **test_registration_fails_with_duplicate_email**: Tests unique email constraint
- **test_registration_fails_with_short_password**: Tests minimum password length (8 characters)
- **test_registration_fails_with_password_mismatch**: Tests password confirmation validation
- **test_registration_fails_with_invalid_country**: Tests country validation (only ID or MY allowed)
- **test_registration_fails_when_name_too_long**: Tests name max length (100 characters)
- **test_registration_fails_when_email_too_long**: Tests email max length (150 characters)
- **test_registration_fails_when_country_too_long**: Tests country max length (10 characters)

### 3. Database & Security Tests (3 tests)
- **test_verification_token_is_stored_in_database**: Verifies email verification token is created
- **test_password_is_hashed**: Confirms passwords are properly hashed
- **test_email_verified_returns_false_in_response**: Validates response includes email_verified: false

### 4. Edge Cases (1 test)
- **test_registration_with_minimum_valid_data**: Tests registration with minimum valid data

## Total Tests: 18

## Key Features of the Tests

1. **Database Isolation**: Uses `RefreshDatabase` trait to ensure clean database state
2. **Queue Faking**: Uses `Queue::fake()` to prevent actual email sending
3. **Comprehensive Assertions**: Tests both HTTP status codes and JSON response structure
4. **Validation Coverage**: All validation rules from RegisterRequest are tested
5. **Security Verification**: Password hashing is verified
6. **Database Verification**: Checks that records are properly created in database tables

## Running the Tests

### Prerequisites
The tests require SQLite PHP driver to be installed. If you encounter the "could not find driver" error, you have two options:

**Option 1: Install SQLite Driver**
```bash
# Ubuntu/Debian
sudo apt-get install php-sqlite3

# CentOS/RHEL
sudo yum install php-pdo

# macOS (with Homebrew)
brew install php
```

**Option 2: Use MySQL/MariaDB for Testing**
Update `phpunit.xml` to use your existing database:
```xml
<env name="DB_CONNECTION" value="mysql"/>
<env name="DB_DATABASE" value="lara_remittance_test"/>
```

Then create the test database:
```bash
mysql -u root -p -e "CREATE DATABASE lara_remittance_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### Run All Tests
```bash
php artisan test --filter RegisterApiTest
```

### Run Specific Test
```bash
php artisan test --filter test_user_can_register_with_valid_data
```

### Run with Verbose Output
```bash
php artisan test --filter RegisterApiTest --verbose
```

## Test Data Format

The tests expect the following request format:

```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "Password123",
  "password_confirmation": "Password123",
  "country": "ID"
}
```

## Expected Response (Success)

```json
{
  "success": true,
  "message": "Registrasi berhasil. Silakan cek email Anda untuk verifikasi.",
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "country": "ID",
    "email_verified": false,
    "created_at": "2024-04-22T12:00:00.000000Z"
  }
}
```

## Expected Response (Validation Error)

```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "email": ["Email sudah terdaftar."],
    "password": ["Konfirmasi password tidak cocok."],
    "country": ["Negara harus berupa MY atau ID."]
  }
}
```

## Notes

- All tests use in-memory SQLite database for speed and isolation
- Email sending is mocked to prevent actual emails during testing
- Tests are independent and can be run in any order
- Each test cleans up after itself using RefreshDatabase trait
