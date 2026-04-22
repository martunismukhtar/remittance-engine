<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use App\Mail\EmailVerificationNotification;
use Tests\TestCase;

class RegisterApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful user registration with valid data.
     */
    public function test_user_can_register_with_valid_data(): void
    {
        Mail::fake(); // Prevent actual email sending

        $validData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $validData);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Registrasi berhasil. Silakan cek email Anda untuk verifikasi.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'country',
                    'email_verified',
                    'created_at',
                ],
            ]);

        // Verify user was created in database
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'name' => 'John Doe',
            'country' => 'ID',
        ]);

        // Verify password is hashed
        $user = User::where('email', 'john@example.com')->first();
        $this->assertNotEquals('Password123', $user->password);

        // Verify email verification token was created
        $this->assertDatabaseHas('email_verifications', [
            'user_id' => $user->id,
        ]);

        // Verify email was queued
        Mail::assertQueued(EmailVerificationNotification::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }

    /**
     * Test successful user registration with Malaysia country.
     */
    public function test_user_can_register_with_malaysia_country(): void
    {
        Queue::fake();

        $validData = [
            'name' => 'Ahmad Ali',
            'email' => 'ahmad@example.com',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
            'country' => 'MY',
        ];

        $response = $this->postJson('/api/register', $validData);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'country' => 'MY',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'ahmad@example.com',
            'country' => 'MY',
        ]);
    }

    /**
     * Test registration fails when name is missing.
     */
    public function test_registration_fails_without_name(): void
    {
        $invalidData = [
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validasi gagal',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['name'],
            ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'test@example.com',
        ]);
    }

    /**
     * Test registration fails when email is missing.
     */
    public function test_registration_fails_without_email(): void
    {
        $invalidData = [
            'name' => 'Test User',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['email'],
            ]);
    }

    /**
     * Test registration fails when password is missing.
     */
    public function test_registration_fails_without_password(): void
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['password'],
            ]);
    }

    /**
     * Test registration fails when country is missing.
     */
    public function test_registration_fails_without_country(): void
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['country'],
            ]);
    }

    /**
     * Test registration fails with invalid email format.
     */
    public function test_registration_fails_with_invalid_email(): void
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['email'],
            ]);
    }

    /**
     * Test registration fails when email already exists.
     */
    public function test_registration_fails_with_duplicate_email(): void
    {
        // Create an existing user
        User::factory()->create([
            'email' => 'existing@example.com',
            'name' => 'Existing User',
            'password' => bcrypt('Password123'),
            'country' => 'ID',
        ]);

        $invalidData = [
            'name' => 'New User',
            'email' => 'existing@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validasi gagal',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['email'],
            ]);

        // Verify error message for duplicate email
        $errors = $response->json('errors');
        $this->assertStringContainsString('sudah terdaftar', $errors['email'][0]);
    }

    /**
     * Test registration fails when password is too short.
     */
    public function test_registration_fails_with_short_password(): void
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Short1',
            'password_confirmation' => 'Short1',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['password'],
            ]);
    }

    /**
     * Test registration fails when password confirmation doesn't match.
     */
    public function test_registration_fails_with_password_mismatch(): void
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'DifferentPass123',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validasi gagal',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['password'],
            ]);

        // Verify error message for password confirmation
        $errors = $response->json('errors');
        $this->assertStringContainsString('Konfirmasi password tidak cocok', $errors['password'][0]);
    }

    /**
     * Test registration fails with invalid country.
     */
    public function test_registration_fails_with_invalid_country(): void
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'SG', // Invalid country
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validasi gagal',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['country'],
            ]);

        // Verify error message for invalid country
        $errors = $response->json('errors');
        $this->assertStringContainsString('Negara harus berupa MY atau ID', $errors['country'][0]);
    }

    /**
     * Test registration fails when name exceeds maximum length.
     */
    public function test_registration_fails_when_name_too_long(): void
    {
        $invalidData = [
            'name' => str_repeat('A', 101), // More than 100 characters
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['name'],
            ]);
    }

    /**
     * Test registration fails when email exceeds maximum length.
     */
    public function test_registration_fails_when_email_too_long(): void
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => str_repeat('a', 150) . '@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['email'],
            ]);
    }

    /**
     * Test registration fails when country exceeds maximum length.
     */
    public function test_registration_fails_when_country_too_long(): void
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'INDONESIA', // More than 10 characters
        ];

        $response = $this->postJson('/api/register', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['country'],
            ]);
    }

    /**
     * Test that verification token is properly stored in database.
     */
    public function test_verification_token_is_stored_in_database(): void
    {
        Queue::fake();

        $validData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $this->postJson('/api/register', $validData);

        $user = User::where('email', 'test@example.com')->first();

        $verificationRecord = DB::table('email_verifications')
            ->where('user_id', $user->id)
            ->first();

        $this->assertNotNull($verificationRecord);
        $this->assertEquals($user->id, $verificationRecord->user_id);
        $this->assertNotEmpty($verificationRecord->token);
        $this->assertNotNull($verificationRecord->created_at);
    }

    /**
     * Test that password is properly hashed.
     */
    public function test_password_is_hashed(): void
    {
        Queue::fake();

        $validData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $this->postJson('/api/register', $validData);

        $user = User::where('email', 'test@example.com')->first();

        $this->assertNotEquals('Password123', $user->password);
        $this->assertTrue(Hash::check('Password123', $user->password));
    }

    /**
     * Test that email_verified field returns false in response.
     */
    public function test_email_verified_returns_false_in_response(): void
    {
        Queue::fake();

        $validData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $validData);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'email_verified' => false,
                ],
            ]);
    }

    /**
     * Test registration with minimum valid data.
     */
    public function test_registration_with_minimum_valid_data(): void
    {
        Queue::fake();

        $validData = [
            'name' => 'A',
            'email' => 'a@b.com',
            'password' => '12345678',
            'password_confirmation' => '12345678',
            'country' => 'ID',
        ];

        $response = $this->postJson('/api/register', $validData);

        $response->assertStatus(201);

        $this->assertDatabaseHas('users', [
            'email' => 'a@b.com',
            'name' => 'A',
        ]);
    }
}
