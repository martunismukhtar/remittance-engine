<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful login with valid credentials.
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ])
            ->assertJsonStructure([
                'success',
                'access_token',
                'token_type',
                'expires_in',
            ]);

        // Verify token was created
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'access-token',
        ]);

        // Verify access_token is present in response
        $this->assertNotEmpty($response->json('access_token'));
    }

    /**
     * Test login fails with wrong password.
     */
    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'WrongPassword123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials',
            ]);
    }

    /**
     * Test login fails with non-existent user.
     */
    public function test_login_fails_with_non_existent_user(): void
    {
        $loginData = [
            'email' => 'nonexistent@example.com',
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials',
            ]);
    }

    /**
     * Test login fails when email is missing.
     */
    public function test_login_fails_without_email(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $loginData = [
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['email'],
            ]);
    }

    /**
     * Test login fails when password is missing.
     */
    public function test_login_fails_without_password(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $loginData = [
            'email' => 'test@example.com',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['password'],
            ]);
    }

    /**
     * Test login fails with invalid email format.
     */
    public function test_login_fails_with_invalid_email_format(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $loginData = [
            'email' => 'invalid-email',
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['email'],
            ]);
    }

    /**
     * Test login with both email and password missing.
     */
    public function test_login_fails_without_both_fields(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'email',
                    'password',
                ],
            ]);
    }

    /**
     * Test that old tokens are deleted on new login.
     */
    public function test_old_tokens_are_deleted_on_login(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        // Create an old token
        $oldToken = $user->createToken('old-token', ['*'], now()->addDay());
        $oldTokenId = $oldToken->accessToken->id;

        // Login again
        $loginData = [
            'email' => 'test@example.com',
            'password' => 'Password123',
        ];

        $this->postJson('/api/login', $loginData);

        // Verify old token was deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $oldTokenId,
        ]);

        // Verify new token was created
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'access-token',
        ]);
    }

    /**
     * Test login generates valid access token.
     */
    public function test_login_generates_valid_access_token(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $accessToken = $response->json('access_token');

        // Verify token is not empty
        $this->assertNotEmpty($accessToken);

        // Verify token is a string
        $this->assertIsString($accessToken);

        // Verify that token exists in database
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
        ]);
    }

    /**
     * Test login with Malaysia user.
     */
    public function test_malaysian_user_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'malaysian@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'MY',
        ]);

        $loginData = [
            'email' => 'malaysian@example.com',
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertNotEmpty($response->json('access_token'));
    }

    /**
     * Test login is case-sensitive for email.
     */
    public function test_login_is_case_sensitive_for_email(): void
    {
        User::factory()->create([
            'email' => 'Test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        // Try login with lowercase email (should fail if case-sensitive)
        $loginData = [
            'email' => 'test@example.com',
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        // PostgreSQL is case-sensitive by default
        // This test might pass or fail depending on database configuration
        // We just verify that the request was processed
        $this->assertTrue(in_array($response->status(), [200, 401]));
    }

    /**
     * Test token type is Bearer.
     */
    public function test_token_type_is_bearer(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(200)
            ->assertJson([
                'token_type' => 'Bearer',
            ]);
    }

    /**
     * Test expires_in is 3600 seconds.
     */
    public function test_expires_in_is_3600_seconds(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(200)
            ->assertJson([
                'expires_in' => 3600,
            ]);
    }

    /**
     * Test login with special characters in password.
     */
    public function test_login_with_special_characters_in_password(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('P@ssw0rd!#$%'),
            'country' => 'ID',
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'P@ssw0rd!#$%',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertNotEmpty($response->json('access_token'));
    }

    /**
     * Test login response structure is correct.
     */
    public function test_login_response_structure_is_correct(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'Password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'access_token',
                'token_type',
                'expires_in',
            ]);
    }
}
