# Design Document: Forgot Password

## Overview

This feature adds password reset functionality to the Chat API. It consists of two backend API endpoints (request reset link, reset password) and two frontend views (forgot password form, reset password form). The implementation leverages Laravel's built-in password broker, which already handles token generation, hashing, storage, expiry, and throttling via the `password_reset_tokens` table configured in `config/auth.php`.

The frontend adds two new guest-only routes (`/forgot-password` and `/reset-password`) following the same patterns established by the existing `LoginView` and `RegisterView` components.

## Architecture

```mermaid
sequenceDiagram
    participant U as User (Browser)
    participant FE as Vue Frontend
    participant API as Laravel API
    participant DB as MySQL
    participant Mail as Mailpit (Dev)

    Note over U,Mail: Flow 1: Request Reset Link
    U->>FE: Enters email on /forgot-password
    FE->>API: POST /api/forgot-password {email}
    API->>DB: Lookup user by email
    alt User exists
        API->>DB: Store hashed token in password_reset_tokens
        API->>Mail: Send reset link email
    end
    API-->>FE: 200 {message: "..."}
    FE-->>U: Display success message

    Note over U,Mail: Flow 2: Reset Password
    U->>FE: Clicks link in email → /reset-password?token=...&email=...
    FE-->>U: Display reset form (email pre-filled)
    U->>FE: Enters new password + confirmation
    FE->>API: POST /api/reset-password {token, email, password, password_confirmation}
    API->>DB: Validate token, update password, delete token
    API-->>FE: 200 {message: "..."}
    FE-->>U: Show success + link to login
```

## Components and Interfaces

### Backend Components

#### 1. PasswordResetController

A new controller at `app/Http/Controllers/PasswordResetController.php` with two public methods:

- `sendResetLink(ForgotPasswordRequest $request): JsonResponse` — Calls `Password::sendResetLink()` with the validated email. Always returns a 200 with a generic success message regardless of whether the email exists (prevents email enumeration).
- `reset(ResetPasswordRequest $request): JsonResponse` — Calls `Password::reset()` with the validated data. On success, updates the user's password and returns 200. On failure (invalid/expired token), returns 422.

#### 2. ForgotPasswordRequest

A new Form Request at `app/Http/Requests/ForgotPasswordRequest.php`:

```php
public function rules(): array
{
    return [
        'email' => ['required', 'email'],
    ];
}
```

#### 3. ResetPasswordRequest

A new Form Request at `app/Http/Requests/ResetPasswordRequest.php`:

```php
public function rules(): array
{
    return [
        'token'    => ['required', 'string'],
        'email'    => ['required', 'email'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ];
}
```

#### 4. API Routes

Two new public routes added to `routes/api.php`:

```php
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink']);
Route::post('/reset-password', [PasswordResetController::class, 'reset']);
```

### Frontend Components

#### 5. ForgotPasswordView.vue

New view at `src/views/ForgotPasswordView.vue`. Contains an email input form. On submit, calls `POST /api/forgot-password`. Displays field-level validation errors using the same inline pattern as `RegisterView`. Shows a success message on 200 response. Includes a "Back to login" link.

#### 6. ResetPasswordView.vue

New view at `src/views/ResetPasswordView.vue`. Reads `token` and `email` from URL query parameters via `useRoute()`. Pre-fills the email field (read-only). Contains password and password_confirmation fields. On submit, calls `POST /api/reset-password`. On success, shows a message with a link to `/login`. Displays field-level errors on 422.

#### 7. Router Updates

Two new guest routes in `src/router/index.ts`:

```typescript
{ path: '/forgot-password', component: () => import('@/views/ForgotPasswordView.vue'), meta: { guest: true } },
{ path: '/reset-password', component: () => import('@/views/ResetPasswordView.vue'), meta: { guest: true } },
```

The existing `router.beforeEach` guard already handles redirecting authenticated users away from `guest` routes to `/messages`.

#### 8. LoginView Update

Add a "Forgot password?" `<RouterLink>` to `/forgot-password` below the password field in `LoginView.vue`.

### Design Decisions

1. **No new Pinia store** — The forgot/reset password flows are stateless fire-and-forget API calls. Adding a store would be unnecessary complexity. The views handle their own local state via `ref`/`reactive`.

2. **Same 200 response for valid and invalid emails** — Requirement 1.2 explicitly requires this to prevent email enumeration. Laravel's `Password::sendResetLink()` returns different statuses internally, but the controller always returns the same message to the client.

3. **Reuse Laravel's password broker** — The `password_reset_tokens` table and broker are already configured in `config/auth.php` with a 60-minute expiry. No migrations needed since Laravel's default migration includes this table.

4. **No custom notification** — Laravel's default `ResetPassword` notification generates the email. We override `ResetPassword::createUrlUsing()` in `AppServiceProvider` to point the link to the frontend URL (`/reset-password?token=...&email=...`) instead of a backend route.

## Data Models

### Existing: `password_reset_tokens` Table

This table is part of Laravel's default migration and is already present in the database:

| Column       | Type         | Description                          |
|-------------|-------------|--------------------------------------|
| email       | varchar(255) | Primary key, the user's email        |
| token       | varchar(255) | Bcrypt-hashed reset token            |
| created_at  | timestamp    | When the token was generated         |

No new migrations are required. The password broker handles token creation, validation, and cleanup automatically.

### API Request/Response Contracts

#### POST /api/forgot-password

Request:
```json
{ "email": "user@example.com" }
```

Success Response (200):
```json
{ "message": "If an account exists for that email, a password reset link has been sent." }
```

Validation Error (422):
```json
{ "message": "The email field is required.", "errors": { "email": ["The email field is required."] } }
```

#### POST /api/reset-password

Request:
```json
{
  "token": "abc123...",
  "email": "user@example.com",
  "password": "newpassword",
  "password_confirmation": "newpassword"
}
```

Success Response (200):
```json
{ "message": "Your password has been reset successfully." }
```

Validation/Token Error (422):
```json
{ "message": "This password reset token is invalid.", "errors": { "email": ["This password reset token is invalid."] } }
```


## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Invariant response for forgot-password endpoint

*For any* email string that passes format validation, the `POST /api/forgot-password` endpoint should always return a 200 status code with the same success message, regardless of whether the email is registered in the system.

**Validates: Requirements 1.1, 1.2**

### Property 2: Invalid email format rejection

*For any* string that is not a valid email format, the `POST /api/forgot-password` endpoint should return a 422 status code with a validation error referencing the email field.

**Validates: Requirements 1.3**

### Property 3: Password reset round trip

*For any* user with a valid password reset token, submitting a new password (>= 8 characters) with matching confirmation should succeed, and the user should subsequently be able to authenticate with the new password.

**Validates: Requirements 2.1**

### Property 4: Invalid token rejection

*For any* random string used as a password reset token that was not generated by the password broker, the `POST /api/reset-password` endpoint should return a 422 status code with an error message.

**Validates: Requirements 2.2**

### Property 5: Short password rejection

*For any* string shorter than 8 characters used as the password in a reset request, the `POST /api/reset-password` endpoint should return a 422 status code with a validation error referencing the password field.

**Validates: Requirements 2.3**

### Property 6: Password confirmation mismatch rejection

*For any* two distinct strings used as password and password_confirmation in a reset request, the `POST /api/reset-password` endpoint should return a 422 status code with a validation error.

**Validates: Requirements 2.5**

### Property 7: Token single-use

*For any* successful password reset, attempting to use the same token a second time should fail with a 422 status code.

**Validates: Requirements 2.6**

### Property 8: Field-level error display

*For any* set of validation errors returned by the API (for either the forgot-password or reset-password endpoints), the corresponding frontend view should display each error message next to its associated form field.

**Validates: Requirements 3.3, 4.4**

### Property 9: URL parameter extraction for reset view

*For any* token string and email address provided as URL query parameters, the Reset_Password_View should extract and use them to pre-fill the form fields.

**Validates: Requirements 4.6**

### Property 10: Authenticated user redirect from guest routes

*For any* authenticated user navigating to `/forgot-password` or `/reset-password`, the router should redirect them to the main application view (`/messages`).

**Validates: Requirements 5.3**

## Error Handling

### Backend Error Handling

| Scenario | Status Code | Response |
|----------|-------------|----------|
| Missing email field on forgot-password | 422 | `{ "message": "...", "errors": { "email": [...] } }` |
| Invalid email format on forgot-password | 422 | `{ "message": "...", "errors": { "email": [...] } }` |
| Valid or non-existent email on forgot-password | 200 | `{ "message": "If an account exists..." }` |
| Missing token/email/password on reset | 422 | `{ "message": "...", "errors": { "<field>": [...] } }` |
| Password too short (< 8 chars) | 422 | `{ "message": "...", "errors": { "password": [...] } }` |
| Password confirmation mismatch | 422 | `{ "message": "...", "errors": { "password": [...] } }` |
| Invalid or expired token | 422 | `{ "message": "...", "errors": { "email": ["This password reset token is invalid."] } }` |
| Successful password reset | 200 | `{ "message": "Your password has been reset successfully." }` |

Laravel's Form Request validation automatically returns 422 with the standard `{ message, errors }` format for validation failures. The password broker returns specific status constants (`Password::RESET_LINK_SENT`, `Password::INVALID_TOKEN`, etc.) which the controller maps to appropriate responses.

### Frontend Error Handling

- **Validation errors (422)**: Parsed from `error.response.data.errors` and displayed inline next to form fields using the same pattern as `RegisterView`.
- **Network errors**: Handled by the global axios interceptor in `src/lib/axios.ts`, which shows a toast notification.
- **Server errors (5xx)**: Handled by the global axios interceptor, which shows a generic error toast.
- **Missing URL parameters**: If `token` or `email` is missing from the URL on the reset password page, the view should display an error message and not render the form.

## Testing Strategy

> **Note:** Per project policy, no test files are to be written for this project. The testing strategy below documents the intended approach for reference only.

### Unit Tests (Examples & Edge Cases)

- Forgot password with missing email field returns 422 (edge case from 1.4)
- Forgot password with valid registered email returns 200 (example from 1.1)
- Reset password with missing fields returns 422 (edge case from 2.4)
- Token expires after 60 minutes (example from 2.7)
- Reset link URL contains frontend base URL, token, and email params (example from 1.6)
- Forgot password view renders email input and submit button (example from 3.1)
- Reset password view pre-fills email from URL (example from 4.1)
- Success state shows link to login page (example from 4.3)
- Loading state disables submit button (example from 3.4, 4.5)
- Guest routes are registered at correct paths (example from 5.1, 5.2)

### Property-Based Tests

Each correctness property (1–10) would be implemented as a single property-based test using a PBT library (e.g., Pest with `faker` for backend, `fast-check` for frontend), running a minimum of 100 iterations each. Each test would be tagged with:

```
Feature: forgot-password, Property {number}: {property_text}
```

The dual approach ensures specific edge cases are caught by unit tests while universal properties are validated across randomized inputs by property tests.
