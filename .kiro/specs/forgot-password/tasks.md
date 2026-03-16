# Implementation Plan: Forgot Password

## Overview

Implement password reset functionality by adding two backend API endpoints (forgot-password, reset-password) using Laravel's built-in password broker, two frontend Vue views (ForgotPasswordView, ResetPasswordView), frontend route registration, and a "Forgot password?" link on the login page. All backend files use `declare(strict_types=1)`, Form Requests for validation, and consistent JSON responses. Frontend views follow existing patterns (Composition API, `<script setup>`, Tailwind CSS, inline field-level errors).

## Tasks

- [x] 1. Create backend Form Requests for password reset
  - [x] 1.1 Create `ForgotPasswordRequest` Form Request
    - Create `backend/app/Http/Requests/ForgotPasswordRequest.php`
    - Validate `email` as required and valid email format
    - _Requirements: 1.3, 1.4_
  - [x] 1.2 Create `ResetPasswordRequest` Form Request
    - Create `backend/app/Http/Requests/ResetPasswordRequest.php`
    - Validate `token` (required, string), `email` (required, email), `password` (required, string, min:8, confirmed)
    - _Requirements: 2.3, 2.4, 2.5_

- [x] 2. Create PasswordResetController with API endpoints
  - [x] 2.1 Create `PasswordResetController` with `sendResetLink` method
    - Create `backend/app/Http/Controllers/PasswordResetController.php`
    - Inject `ForgotPasswordRequest`, call `Password::sendResetLink()`
    - Always return 200 with generic message regardless of whether email exists (prevents email enumeration)
    - _Requirements: 1.1, 1.2, 1.5_
  - [x] 2.2 Add `reset` method to `PasswordResetController`
    - Inject `ResetPasswordRequest`, call `Password::reset()`
    - On success: hash and save new password, return 200 with success message
    - On failure (invalid/expired token): return 422 with error message
    - Token is automatically deleted by Laravel's password broker on successful reset
    - _Requirements: 2.1, 2.2, 2.6, 2.7_
  - [x] 2.3 Register API routes for password reset
    - Add `POST /api/forgot-password` and `POST /api/reset-password` as public routes in `backend/routes/api.php`
    - _Requirements: 1.1, 2.1_

- [x] 3. Configure password reset link to point to frontend
  - [x] 3.1 Override `ResetPassword::createUrlUsing()` in `AppServiceProvider`
    - Set the reset link URL to point to the frontend `/reset-password` route with `token` and `email` as query parameters
    - Use the `FRONTEND_URL` env variable or fallback to `config('app.frontend_url')`
    - _Requirements: 1.6_

- [x] 4. Checkpoint - Backend complete
  - Ensure backend endpoints are functional. Run `docker compose exec backend php artisan route:list` to verify routes are registered. Ask the user if questions arise.

- [x] 5. Create frontend ForgotPasswordView
  - [x] 5.1 Create `ForgotPasswordView.vue`
    - Create `frontend/src/views/ForgotPasswordView.vue`
    - Add email input field and submit button
    - On submit, call `POST /api/forgot-password` via `api` from `@/lib/axios`
    - Display field-level validation errors inline (same pattern as `RegisterView`)
    - Show success message on 200 response
    - Disable submit button and show loading indicator while request is in progress
    - Include a "Back to login" `<RouterLink>` to `/login`
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5_

- [x] 6. Create frontend ResetPasswordView
  - [x] 6.1 Create `ResetPasswordView.vue`
    - Create `frontend/src/views/ResetPasswordView.vue`
    - Read `token` and `email` from URL query parameters via `useRoute()`
    - Pre-fill email field (read-only) from URL parameter
    - Add password and password_confirmation input fields and submit button
    - On submit, call `POST /api/reset-password` via `api` from `@/lib/axios`
    - Display field-level validation errors inline (same pattern as `RegisterView`)
    - On success, show message with a `<RouterLink>` to `/login`
    - Disable submit button and show loading indicator while request is in progress
    - If `token` or `email` is missing from URL, display an error message instead of the form
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6_

- [x] 7. Register frontend routes and add login page link
  - [x] 7.1 Add forgot-password and reset-password routes to Vue Router
    - Add `/forgot-password` route with `meta: { guest: true }` pointing to `ForgotPasswordView`
    - Add `/reset-password` route with `meta: { guest: true }` pointing to `ResetPasswordView`
    - Existing `router.beforeEach` guard already redirects authenticated users away from guest routes to `/messages`
    - _Requirements: 5.1, 5.2, 5.3_
  - [x] 7.2 Add "Forgot password?" link to `LoginView.vue`
    - Add a `<RouterLink>` to `/forgot-password` below the password field in `frontend/src/views/LoginView.vue`
    - _Requirements: 3.6_

- [x] 8. Final checkpoint
  - Ensure all components are wired together and routes are accessible. Ask the user if questions arise.

## Notes

- No test tasks are included per project policy (no-tests.md)
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation
- Backend leverages Laravel's built-in password broker — no new migrations needed
