# JWT Authentication API Documentation

## Installation

The JWT authentication system has been successfully installed and configured with following components:

1. **tymon/jwt-auth** package installed
2. JWT configuration published to `config/jwt.php`
3. JWT secret key generated in `.env`
4. User model updated to implement `JWTSubject`
5. AuthController created with login, logout, and refresh token methods
6. API routes configured
7. Auth guards configured in `config/auth.php`

## API Endpoints

### 1. Login

**Endpoint:** `POST /api/login`

**Request Body:**
```json
{
    "email": "user@example.com",
    "password": "password123"
}
```

**Success Response (200):**
```json
{
    "success": true,
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

**Error Response (401):**
```json
{
    "success": false,
    "message": "Invalid credentials"
}
```

### 2. Get Authenticated User

**Endpoint:** `GET /api/me`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Success Response (200):**
```json
{
    "success": true,
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "user@example.com",
        "country": "ID",
        "created_at": "2024-04-16T14:00:00.000000Z",
        "updated_at": "2024-04-16T14:00:00.000000Z"
    }
}
```

**Error Response (401):**
```json
{
    "message": "Unauthenticated."
}
```

### 3. Refresh Token

**Endpoint:** `POST /api/refresh`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Success Response (200):**
```json
{
    "success": true,
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

**Error Response (401):**
```json
{
    "message": "Unauthenticated."
}
```

### 4. Logout

**Endpoint:** `POST /api/logout`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Success Response (200):**
```json
{
    "success": true,
    "message": "Successfully logged out"
}
```

**Error Response (401):**
```json
{
    "message": "Unauthenticated."
}
```

## Usage Example

### 1. First, login to get tokens
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "password": "password123"
  }'
```

Response will include both `access_token` and `refresh_token`.

### 2. Use the access token to access protected routes
```bash
curl -X GET http://localhost:8000/api/me \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

### 3. Refresh tokens when access token is about to expire
```bash
curl -X POST http://localhost:8000/api/refresh \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

This will return a new pair of `access_token` and `refresh_token`.

### 4. Logout to invalidate tokens
```bash
curl -X POST http://localhost:8000/api/logout \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

## Token Configuration

The JWT token configuration can be found in `config/jwt.php`. Default settings:

- **Access Token TTL:** 60 minutes (configurable)
- **Refresh Token TTL:** 20160 minutes (2 weeks)
- **Algorithm:** HS256
- **Required Claims:** iss, iat, exp, nbf, sub, jti

## Testing with Postman

1. Import the collection or create a new request
2. Set the method to POST for `/api/login`
3. Add JSON body with email and password
4. Send the request and copy both `access_token` and `refresh_token` from the response
5. For protected routes, go to the Authorization tab
6. Select "Bearer Token" type
7. Paste your access token in the token field
8. Send the request

## Middleware

The API routes are protected with `auth:api` middleware. This ensures that:
- Only authenticated users can access the protected routes
- The JWT token is validated on each request
- The token is checked for expiration

## Notes

- The **access token** expires after the configured TTL (default: 60 minutes)
- The **refresh token** is valid for 14 days (20160 minutes)
- Use the `/api/refresh` endpoint with your access token to get a new access and refresh token pair before it expires
- After logout, both tokens are blacklisted and cannot be used again
- Always send the `Authorization: Bearer {access_token}` header for protected routes
- Store the refresh token securely on the client side and use it to obtain new access tokens
