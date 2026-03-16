<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const API_FORGOT_PASSWORD = '/api/v1/forgot-password';

    private const API_RESET_PASSWORD = '/api/v1/reset-password';

    /**
     * PWN-001: Successful password reset with valid email (request link and complete reset).
     */
    public function test_successful_password_reset_flow(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'valid_user@example.com',
            'password' => Hash::make('old_password123!'),
        ]);

        $response = $this->postJson(self::API_FORGOT_PASSWORD, [
            'email' => 'valid_user@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('message', 'If an account exists for that email, a password reset link has been sent.');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $resetResponse = $this->postJson(self::API_RESET_PASSWORD, [
            'email' => 'valid_user@example.com',
            'token' => $token,
            'password' => 'new_strong_password456!',
            'password_confirmation' => 'new_strong_password456!',
        ]);

        $resetResponse->assertStatus(200);
        $resetResponse->assertJsonPath('message', 'Your password has been reset successfully.');

        $user->refresh();
        $this->assertTrue(Hash::check('new_strong_password456!', $user->password));
        $this->assertFalse(Hash::check('old_password123!', $user->password));
    }

    /**
     * PWN-002: Password reset with non-existent email returns same success message (prevents enumeration).
     */
    public function test_forgot_password_returns_same_message_for_nonexistent_email(): void
    {
        $response = $this->postJson(self::API_FORGOT_PASSWORD, [
            'email' => 'nonexistent@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('message', 'If an account exists for that email, a password reset link has been sent.');
    }

    /**
     * PWN-003: Password reset request with invalid email format.
     */
    public function test_forgot_password_fails_with_invalid_email_format(): void
    {
        $response = $this->postJson(self::API_FORGOT_PASSWORD, [
            'email' => 'invalid-format',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /**
     * PWN-004: Password reset with expired or invalid token.
     */
    public function test_reset_password_fails_with_invalid_token(): void
    {
        $user = User::factory()->create(['email' => 'valid_user@example.com']);

        $response = $this->postJson(self::API_RESET_PASSWORD, [
            'email' => 'valid_user@example.com',
            'token' => 'invalid_or_expired_token',
            'password' => 'new_strong_password456!',
            'password_confirmation' => 'new_strong_password456!',
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['errors' => ['email']]);
        $user->refresh();
        $this->assertFalse(Hash::check('new_strong_password456!', $user->password));
    }

    /**
     * PWN-005: Valid new password with matching confirmation succeeds.
     */
    public function test_reset_password_succeeds_with_valid_password_and_confirmation(): void
    {
        $user = User::factory()->create(['email' => 'valid_user@example.com']);
        $token = Password::broker()->createToken($user);

        $response = $this->postJson(self::API_RESET_PASSWORD, [
            'email' => 'valid_user@example.com',
            'token' => $token,
            'password' => 'new_strong_password456!',
            'password_confirmation' => 'new_strong_password456!',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('message', 'Your password has been reset successfully.');
        $user->refresh();
        $this->assertTrue(Hash::check('new_strong_password456!', $user->password));
    }

    /**
     * PWN-006: New password fails strength requirements during reset.
     */
    public function test_reset_password_fails_with_weak_password(): void
    {
        $user = User::factory()->create(['email' => 'valid_user@example.com']);
        $token = Password::broker()->createToken($user);

        $response = $this->postJson(self::API_RESET_PASSWORD, [
            'email' => 'valid_user@example.com',
            'token' => $token,
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
        $user->refresh();
        $this->assertFalse(Hash::check('short', $user->password));
    }

    /**
     * PWN-007: Password and confirmation do not match during reset.
     */
    public function test_reset_password_fails_when_confirmation_does_not_match(): void
    {
        $user = User::factory()->create(['email' => 'valid_user@example.com']);
        $token = Password::broker()->createToken($user);

        $response = $this->postJson(self::API_RESET_PASSWORD, [
            'email' => 'valid_user@example.com',
            'token' => $token,
            'password' => 'new_strong_password456!',
            'password_confirmation' => 'different_password789!',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
        $user->refresh();
        $this->assertFalse(Hash::check('new_strong_password456!', $user->password));
    }

    /**
     * Forgot password with missing email.
     */
    public function test_forgot_password_fails_with_missing_email(): void
    {
        $response = $this->postJson(self::API_FORGOT_PASSWORD, []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }
}
