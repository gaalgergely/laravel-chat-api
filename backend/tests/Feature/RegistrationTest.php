<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const API_REGISTER = '/api/v1/register';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    /**
     * REG-001: Successful registration with valid data.
     */
    public function test_successful_registration_with_valid_data(): void
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'valid_email@example.com',
            'password' => 'strong_password123!',
            'password_confirmation' => 'strong_password123!',
        ];

        $response = $this->postJson(self::API_REGISTER, $payload);

        $response->assertStatus(201);
        $response->assertJsonStructure(['data' => ['id', 'name', 'email', 'created_at']]);
        $response->assertJsonPath('data.email', 'valid_email@example.com');
        $response->assertJsonPath('data.name', 'John Doe');

        $this->assertDatabaseHas('users', [
            'email' => 'valid_email@example.com',
            'name' => 'John Doe',
        ]);
    }

    /**
     * REG-002: Registration with an existing email address.
     */
    public function test_registration_fails_with_existing_email(): void
    {
        User::factory()->create(['email' => 'existing_email@example.com']);

        $payload = [
            'name' => 'Jane Smith',
            'email' => 'existing_email@example.com',
            'password' => 'strong_password123!',
            'password_confirmation' => 'strong_password123!',
        ];

        $response = $this->postJson(self::API_REGISTER, $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
        $this->assertDatabaseCount('users', 1);
    }

    /**
     * REG-003: Registration with an invalid email format.
     */
    public function test_registration_fails_with_invalid_email_format(): void
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'invalid-email',
            'password' => 'strong_password123!',
            'password_confirmation' => 'strong_password123!',
        ];

        $response = $this->postJson(self::API_REGISTER, $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
        $this->assertDatabaseCount('users', 0);
    }

    /**
     * REG-004: Registration without password confirmation or with conflicting passwords.
     */
    public function test_registration_fails_when_password_confirmation_does_not_match(): void
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'valid_email@example.com',
            'password' => 'strong_password123!',
            'password_confirmation' => 'different_password456!',
        ];

        $response = $this->postJson(self::API_REGISTER, $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
        $this->assertDatabaseCount('users', 0);
    }

    /**
     * REG-005: Registration with insufficient password strength.
     */
    public function test_registration_fails_with_weak_password(): void
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'valid_email@example.com',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ];

        $response = $this->postJson(self::API_REGISTER, $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
        $this->assertDatabaseCount('users', 0);
    }

    /**
     * REG-006: Registration with required fields left blank.
     */
    public function test_registration_fails_with_required_fields_blank(): void
    {
        $response = $this->postJson(self::API_REGISTER, []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    /**
     * REG-005 variant: Password without numbers fails.
     */
    public function test_registration_fails_when_password_lacks_numbers(): void
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'valid_email@example.com',
            'password' => 'strong_password!!!',
            'password_confirmation' => 'strong_password!!!',
        ];

        $response = $this->postJson(self::API_REGISTER, $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
    }

    /**
     * REG-005 variant: Password without symbols fails.
     */
    public function test_registration_fails_when_password_lacks_symbols(): void
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'valid_email@example.com',
            'password' => 'strongpassword123',
            'password_confirmation' => 'strongpassword123',
        ];

        $response = $this->postJson(self::API_REGISTER, $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
    }
}
