# Implementation Plan: Chat API

## Overview

Full-stack chat application with a Laravel 11+ REST API backend and Vue 3 SPA frontend, orchestrated via Docker Compose. The backend provides user registration with email verification, mutual friendship management, and text messaging between friends. The frontend consumes the API through Axios with Pinia-managed state. Nginx reverse proxy routes `/api/*` to PHP-FPM and everything else to Vite.

## Tasks

- [x] 1. Docker Compose environment setup
  - [x] 1.1 Create root `docker-compose.yml` with all six services (nginx, backend, frontend, db, phpmyadmin, mailpit)
    - Define `nginx` service using `nginx:alpine` image, port 80, mounting `./docker/nginx/default.conf`
    - Define `backend` service building from `./backend/Dockerfile`, exposing port 9000 internally, mounting `./backend:/var/www/html`
    - Define `frontend` service building from `./frontend/Dockerfile`, exposing port 5173 internally, mounting `./frontend:/app` with anonymous volume for `/app/node_modules`
    - Define `db` service using `mysql:8.0`, port 3306, named volume `db_data` for persistence
    - Define `phpmyadmin` service using `phpmyadmin:latest`, port 8080
    - Define `mailpit` service using `axllent/mailpit`, ports 8025 (UI) and 1025 (SMTP)
    - Use `.env` file for configurable database credentials, ports, and app settings
    - _Requirements: 25.1, 25.2, 25.3, 25.4, 25.5, 25.6, 25.7, 25.8, 25.12, 25.13, 25.14, 25.15_
  - [x] 1.2 Create root `.env.example` with all environment variables for Docker Compose
    - Include DB credentials, app ports, mail settings, API URL
    - _Requirements: 25.8_
  - [x] 1.3 Create `docker/nginx/default.conf` for Nginx reverse proxy
    - Route `/api/*` to backend PHP-FPM on port 9000 with fastcgi params
    - Route `/email/verify` to backend for Laravel email verification
    - Proxy all other requests to frontend Vite dev server on port 5173 with WebSocket upgrade headers
    - _Requirements: 25.5, 15.5_
  - [x] 1.4 Create `backend/Dockerfile` for PHP-FPM 8.3+ with required extensions
    - Install pdo_mysql, mbstring, exif, pcntl, bcmath, gd extensions
    - Copy Composer binary, install dependencies
    - _Requirements: 25.9_
  - [x] 1.5 Create `frontend/Dockerfile` for Node.js 20 with Vite dev server
    - Use `node:20-alpine`, install npm dependencies, expose port 5173, run `npm run dev -- --host 0.0.0.0`
    - _Requirements: 25.10_

- [x] 2. Checkpoint - Verify Docker environment
  - Ensure all containers build and start with `docker compose up --build`, ask the user if questions arise.

- [x] 3. Backend Laravel project scaffolding
  - [x] 3.1 Initialize Laravel 11+ project in `backend/` folder
    - Run `composer create-project laravel/laravel` or scaffold manually
    - Configure `backend/.env` with database connection to `db` container, mail settings pointing to Mailpit (MAIL_MAILER=smtp, MAIL_HOST=mailpit, MAIL_PORT=1025)
    - Install Laravel Sanctum via Composer
    - _Requirements: 26.1, 26.4, 3.4, 25.15_
  - [x] 3.2 Create database migrations for `friend_requests`, `friendships`, and `messages` tables
    - `friend_requests`: sender_id, recipient_id with foreign keys to users, unique composite index on (sender_id, recipient_id)
    - `friendships`: user_id, friend_id with foreign keys to users, unique composite index on (user_id, friend_id)
    - `messages`: sender_id, recipient_id with foreign keys to users, body (text), composite index on (sender_id, recipient_id, created_at)
    - _Requirements: 12.1, 12.4_
  - [x] 3.3 Create Eloquent models: `FriendRequest`, `Friendship`, `Message` and update `User` model
    - `User` model: implement `MustVerifyEmail`, add `HasApiTokens` trait, define relationships (sentFriendRequests, receivedFriendRequests, sentMessages, receivedMessages), add `friends()` scope and `isFriendWith()` / `isActive()` helper methods
    - `FriendRequest` model: belongsTo sender and recipient
    - `Friendship` model: belongsTo user and friend
    - `Message` model: belongsTo sender and recipient
    - _Requirements: 12.2_

- [x] 4. Backend authentication endpoints
  - [x] 4.1 Create `RegisterRequest` form request and `AuthController@register`
    - Validate name (required|string|max:255), email (required|email|unique:users), password (required|string|min:8|confirmed)
    - Create user, trigger email verification notification, return `UserResource` with 201
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 2.1, 12.3_
  - [x] 4.2 Create `LoginRequest` form request and `AuthController@login`
    - Validate email (required|email), password (required|string)
    - Verify credentials, create Sanctum token, return token + `UserResource`
    - Return 401 for invalid credentials
    - _Requirements: 3.1, 3.2, 3.4, 12.3_
  - [x] 4.3 Implement `AuthController@logout`
    - Revoke current access token via `$request->user()->currentAccessToken()->delete()`
    - Return success response
    - _Requirements: 3.3_
  - [x] 4.4 Create `VerificationController` with `verify` and `resend` actions
    - `verify`: validate signed URL, mark user as verified via `markEmailAsVerified()`
    - `resend`: send new verification notification via `sendEmailVerificationNotification()`
    - _Requirements: 2.2, 2.3, 2.4_
  - [x] 4.5 Create `UserResource` API resource class
    - Return id, name, email, email_verified_at, created_at
    - _Requirements: 11.4_
  - [x] 4.6 Create custom `EnsureEmailIsVerified` middleware
    - Check `email_verified_at` is not null, return 403 with descriptive message if unverified
    - _Requirements: 2.5_
  - [x] 4.7 Register API routes for auth and verification in `routes/api.php`
    - POST `/register`, POST `/login` (public)
    - POST `/logout`, POST `/email/verify/{id}/{hash}`, POST `/email/resend` (auth:sanctum)
    - _Requirements: 3.4, 3.5_

- [x] 5. Checkpoint - Verify authentication flow
  - Ensure registration, login, logout, and email verification endpoints work correctly. Ask the user if questions arise.

- [x] 6. Backend user listing and friend management endpoints
  - [x] 6.1 Create `UserController@index` for paginated active user listing
    - Return paginated active users excluding the requesting user
    - Support `?name=` filter with `LIKE %name%` (case-insensitive)
    - Support `?page=` and `?per_page=` parameters (default 15)
    - Return empty data set with valid pagination metadata if page exceeds total
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5_
  - [x] 6.2 Create `FriendRequestStoreRequest` form request and `FriendRequestController@store`
    - Validate recipient_id exists, target is active, not self, no existing pending request or friendship
    - Return 201 on success, 422 for inactive/self, 409 for duplicate, 404 for non-existent user
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 12.3_
  - [x] 6.3 Create `FriendRequestController@index` for listing received pending requests
    - Return received pending friend requests with sender details via `FriendRequestResource`
    - _Requirements: 7.2_
  - [x] 6.4 Implement `FriendRequestController@accept` and `FriendRequestController@decline`
    - `accept`: verify recipient is current user (403 if not), create friendship row, delete friend request
    - `decline`: verify recipient is current user (403 if not), delete friend request
    - Return 404 if request doesn't exist or is no longer pending
    - _Requirements: 6.1, 6.2, 6.3, 6.4_
  - [x] 6.5 Create `FriendController@index` for paginated friends list
    - Query friendships where user_id or friend_id matches current user
    - Return paginated list of friend users via resource
    - _Requirements: 7.1, 7.3_
  - [x] 6.6 Create `FriendController@destroy` for removing a friendship
    - Find friendship row where either (user_id, friend_id) matches, delete it
    - Return 404 if friendship doesn't exist, retain existing messages
    - _Requirements: 8.1, 8.2, 8.3_
  - [x] 6.7 Create `FriendRequestResource` and `FriendshipResource` API resource classes
    - `FriendRequestResource`: id, sender (UserResource), created_at
    - `FriendshipResource`: id, friend (UserResource), created_at
    - _Requirements: 11.4_
  - [x] 6.8 Register routes for users, friend requests, and friends in `routes/api.php`
    - All routes require `auth:sanctum` and `verified` middleware
    - GET `/users`, POST/GET `/friend-requests`, PUT `/friend-requests/{id}/accept`, PUT `/friend-requests/{id}/decline`, GET `/friends`, DELETE `/friends/{user}`
    - _Requirements: 2.5_

- [x] 7. Backend messaging endpoints
  - [x] 7.1 Create `MessageStoreRequest` form request and `MessageController@store`
    - Validate body (required|string|max:5000)
    - Check friendship exists between sender and recipient, return 403 if not
    - Create message record, return `MessageResource` with 201
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 12.3_
  - [x] 7.2 Create `MessageController@index` for paginated message history
    - Validate friendship exists, return 403 if not
    - Return paginated messages between the two users ordered by `created_at` desc
    - Include sender_id, recipient_id, body, created_at in each message
    - _Requirements: 10.1, 10.2, 10.3, 10.4_
  - [x] 7.3 Create `MessageResource` API resource class
    - Return id, sender_id, recipient_id, body, created_at
    - _Requirements: 11.4_
  - [x] 7.4 Register messaging routes in `routes/api.php`
    - GET `/messages/{user}`, POST `/messages/{user}` with `auth:sanctum` and `verified` middleware
    - _Requirements: 2.5_

- [x] 8. Backend error handling and response consistency
  - [x] 8.1 Configure Laravel exception handler to always return JSON for `/api/*` routes
    - Ensure `Accept: application/json` handling or `expectsJson()` check
    - Format 500 errors without stack traces in production
    - Return consistent error structure: `{ "message": "...", "errors": { ... } }` for 422s
    - _Requirements: 11.1, 11.2, 11.3_

- [x] 9. Backend seed data
  - [x] 9.1 Create model factories for User, FriendRequest, Friendship, and Message
    - Generate realistic fake data using Faker
    - _Requirements: 27.1_
  - [x] 9.2 Create database seeder with sample data
    - Create active users with verified emails and known credentials (e.g., `test@example.com` / `password`)
    - Create inactive users for email verification testing
    - Create sample friendships, pending friend requests, and messages between seeded users
    - Ensure seeder is re-runnable with `php artisan migrate:fresh --seed`
    - _Requirements: 27.2, 27.3, 27.4, 27.5, 27.6, 27.7_

- [x] 10. Checkpoint - Verify complete backend API
  - Ensure all API endpoints work correctly, seed data loads properly. Ask the user if questions arise.

- [x] 11. Frontend project scaffolding
  - [x] 11.1 Initialize Vue 3 project in `frontend/` folder with Vite and TypeScript
    - Set up `package.json`, `vite.config.ts`, `tsconfig.json`
    - Install Vue Router, Pinia, Axios, Tailwind CSS
    - _Requirements: 15.1, 15.2, 15.3, 15.4, 26.2, 26.5_
  - [x] 11.2 Configure Tailwind CSS with Vite via PostCSS
    - Create `tailwind.config.js` and `postcss.config.js`
    - Include Tailwind directives in main CSS entry point
    - _Requirements: 15.6, 15.7_
  - [x] 11.3 Create TypeScript interfaces for User, FriendRequest, Message, PaginationMeta, PaginatedResponse
    - Define in `frontend/src/types/index.ts`
    - _Requirements: 11.1_
  - [x] 11.4 Create Axios instance with base URL and interceptors in `frontend/src/lib/axios.ts`
    - Configure `baseURL` from `import.meta.env.VITE_API_URL` or `/api`
    - Add request interceptor to attach Bearer token from auth store
    - Add response interceptor: clear auth state and redirect to `/login` on 401
    - _Requirements: 15.4, 22.4, 24.1, 24.2_

- [x] 12. Frontend Pinia stores
  - [x] 12.1 Create `useAuthStore` with login, register, logout, fetchUser, resendVerification actions
    - Manage token and user state, persist token to localStorage
    - Getters: isAuthenticated, isVerified, userName
    - _Requirements: 15.3, 17.2, 22.4_
  - [x] 12.2 Create `useUserStore` with fetchUsers action
    - Manage users list, pagination metadata, and name filter state
    - Support page, perPage, and name parameters
    - _Requirements: 15.3_
  - [x] 12.3 Create `useFriendStore` with friend and friend request management actions
    - Actions: fetchFriends, fetchFriendRequests, sendFriendRequest, acceptRequest, declineRequest, removeFriend
    - Manage friends list, friend requests list, and pagination
    - _Requirements: 15.3_
  - [x] 12.4 Create `useMessageStore` with fetchMessages and sendMessage actions
    - Manage conversations keyed by user ID, pagination per conversation
    - _Requirements: 15.3_

- [x] 13. Frontend routing and guards
  - [x] 13.1 Configure Vue Router with all routes and navigation guards
    - Define routes: `/login`, `/register`, `/verify-email`, `/users`, `/friends`, `/messages/:userId?`, `/` redirect to `/messages`
    - `beforeEach` guard: redirect unauthenticated users to `/login` for protected routes
    - Redirect authenticated users away from guest-only routes (`/login`, `/register`) to `/messages`
    - Redirect authenticated but unverified users to `/verify-email` for verified-only routes
    - _Requirements: 22.1, 22.2, 22.3_

- [ ] 14. Frontend layout and navigation
  - [ ] 14.1 Create `AppLayout` component with navigation bar
    - Display nav links to Users, Friends, Messages for authenticated users
    - Display authenticated user's name in the nav bar
    - Provide logout button that calls auth store logout, clears state, redirects to `/login`
    - Responsive layout adapting to screen widths 320px and above using Tailwind CSS
    - _Requirements: 23.1, 23.2, 23.3, 23.4_
  - [ ] 14.2 Create global error handler and fallback error display
    - Set `app.config.errorHandler` to catch unhandled component errors
    - Display fallback error message instead of blank screen
    - _Requirements: 24.3_

- [ ] 15. Frontend authentication views
  - [ ] 15.1 Create `RegisterView` component
    - Form with name, email, password, password confirmation fields
    - Submit sends registration request via auth store, display success message on completion
    - Display field-level validation errors from 422 responses next to corresponding fields
    - Disable submit button and show loading indicator while request is in progress
    - Navigation link to login view
    - _Requirements: 16.1, 16.2, 16.3, 16.4, 17.4_
  - [ ] 15.2 Create `LoginView` component
    - Form with email and password fields
    - Submit sends login request via auth store, store token, redirect to main view
    - Display error message on 401 response
    - Disable submit button and show loading indicator while request is in progress
    - Navigation link to register view
    - _Requirements: 17.1, 17.2, 17.3, 17.4, 17.5_
  - [ ] 15.3 Create `VerifyEmailView` component
    - Display verification notice informing user to check email
    - Provide resend verification button that calls auth store resendVerification
    - Display confirmation message when resend succeeds
    - _Requirements: 18.1, 18.2, 18.3_

- [ ] 16. Checkpoint - Verify frontend auth flow
  - Ensure registration, login, logout, email verification notice, and route guards work end-to-end. Ask the user if questions arise.

- [ ] 17. Frontend application views
  - [ ] 17.1 Create `UserListView` component
    - Display paginated list of active users from user store
    - Text input for name filter with 300ms debounce before sending filtered request
    - Pagination controls for navigating between pages
    - "Send Friend Request" button next to users who are not already friends or pending recipients
    - _Requirements: 19.1, 19.2, 19.3, 19.4, 19.5_
  - [ ] 17.2 Create `FriendManagementView` component
    - Display list of confirmed friends with remove button for each
    - Display list of pending received friend requests with accept/decline buttons
    - On accept: send accept request, move user to friends list on success
    - On decline: send decline request, remove from pending list on success
    - On remove: send remove request, remove from friends list on success
    - Display error notification on failed requests
    - _Requirements: 20.1, 20.2, 20.3, 20.4, 20.5, 20.6_
  - [ ] 17.3 Create `MessagingView` component
    - Friend selector sidebar listing friends for conversation selection
    - Display paginated message history with selected friend, newest messages visible first
    - Text input and send button for composing new messages
    - On send: call message store, append returned message to conversation on success
    - Display validation errors near message input on 422 responses
    - "Load More" button to retrieve older messages
    - Display sender name, message body, and formatted timestamp for each message
    - _Requirements: 21.1, 21.2, 21.3, 21.4, 21.5, 21.6_
  - [ ] 17.4 Create shared `FieldError` component for displaying field-level validation errors
    - Accept errors object and field name as props
    - Render error messages adjacent to form fields
    - _Requirements: 16.3, 24.1_

- [ ] 18. Frontend error handling integration
  - [ ] 18.1 Add global error notification component for 500 and network errors
    - Display "Something went wrong" toast on 500 responses
    - Display "Check your internet connection" toast on network errors
    - Wire into Axios response interceptor
    - _Requirements: 24.1, 24.2_

- [ ] 19. Project documentation
  - [ ] 19.1 Create `README.md` at project root
    - List system prerequisites: PHP 8.3+, Laravel 11+, MySQL 8.0, Node.js 20+, Docker, Docker Compose
    - Docker Compose setup instructions: how to build and start all containers, run migrations inside backend container
    - Document URLs and ports: app (80), phpMyAdmin (8080), Mailpit UI (8025)
    - Installation instructions: environment setup, dependency installation, database migration steps
    - API usage instructions with endpoint descriptions and example requests
    - Document seeded test user credentials and how to run the seeder
    - _Requirements: 13.1, 13.2, 13.3, 13.4, 13.5, 13.6, 27.8_

- [ ] 20. Final checkpoint - Verify complete application
  - Ensure all frontend views render correctly, all API integrations work, navigation and route guards function properly. Ask the user if questions arise.

## Notes

- No test tasks are included per project policy
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation at key milestones
- Backend is fully implemented before frontend to ensure stable API contracts