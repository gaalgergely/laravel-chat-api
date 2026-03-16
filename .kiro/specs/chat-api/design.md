# Design Document: Chat API

## Overview

This design describes a full-stack chat application with a Laravel 11+ REST API backend and a Vue 3 SPA frontend, orchestrated via Docker Compose. The system enables user registration with email verification, mutual friendship management, and text messaging between friends.

The architecture follows a clean separation: the backend exposes a stateless JSON API authenticated via Laravel Sanctum tokens, while the frontend consumes it through Axios with Pinia-managed state. Nginx acts as a reverse proxy, routing `/api/*` requests to PHP-FPM and all other requests to the Vite dev server.

Key design decisions:
- **Sanctum API tokens** (not SPA/cookie auth) since frontend and backend are separate containers with distinct origins
- **Friendship modeled as a single row** with a composite unique constraint, queried bidirectionally, to avoid data duplication
- **Friend requests as a separate table** with status tracking, decoupled from the friendship table
- **Laravel API Resources** for consistent response formatting across all endpoints
- **Form Request classes** for all input validation, keeping controllers thin
- **Pinia stores** organized by domain (auth, users, friends, messages) for clear state boundaries

## Architecture

### System Architecture

```mermaid
graph TB
    subgraph Docker Compose
        subgraph Nginx["Nginx Container :80"]
            NG[Reverse Proxy]
        end
        subgraph Backend["Backend Container :9000"]
            PHP[PHP-FPM 8.3+]
            Laravel[Laravel 11+]
            Sanctum[Sanctum Auth]
        end
        subgraph Frontend["Frontend Container :5173"]
            Node[Node.js]
            Vite[Vite Dev Server]
            Vue[Vue 3 SPA]
        end
        subgraph DB["Database Container :3306"]
            MySQL[(MySQL 8.0)]
        end
        subgraph PMA["phpMyAdmin Container :8080"]
            PhpMyAdmin[phpMyAdmin]
        end
        subgraph Mail["Mailpit Container :1025/:8025"]
            Mailpit[Mailpit SMTP + UI]
        end
    end

    Client[Browser] -->|HTTP :80| NG
    NG -->|/api/*| PHP
    NG -->|/*| Vite
    PHP --> MySQL
    PHP -->|SMTP :1025| Mailpit
    PhpMyAdmin --> MySQL
```

### Request Flow

```mermaid
sequenceDiagram
    participant B as Browser
    participant N as Nginx
    participant V as Vite/Vue SPA
    participant L as Laravel API
    participant D as MySQL

    B->>N: GET / (any non-API route)
    N->>V: Proxy to Vite :5173
    V-->>B: Vue SPA HTML/JS

    B->>N: POST /api/login
    N->>L: Proxy to PHP-FPM :9000
    L->>D: Query user credentials
    D-->>L: User record
    L-->>B: { token, user }

    B->>N: GET /api/users (Bearer token)
    N->>L: Proxy to PHP-FPM
    L->>L: Sanctum token validation
    L->>D: Query active users
    D-->>L: Paginated results
    L-->>B: { data, meta }
```

## Components and Interfaces

### Backend Components

#### API Routes (`backend/routes/api.php`)

All routes prefixed with `/api`:

| Method | Endpoint | Auth | Verified | Controller Method | Description |
|--------|----------|------|----------|-------------------|-------------|
| POST | `/register` | No | — | `AuthController@register` | Register new user |
| POST | `/login` | No | — | `AuthController@login` | Login, get token |
| POST | `/logout` | Yes | — | `AuthController@logout` | Revoke token |
| POST | `/email/verify/{id}/{hash}` | Yes | — | `VerificationController@verify` | Verify email |
| POST | `/email/resend` | Yes | — | `VerificationController@resend` | Resend verification |
| GET | `/users` | Yes | Yes | `UserController@index` | List active users |
| POST | `/friend-requests` | Yes | Yes | `FriendRequestController@store` | Send friend request |
| GET | `/friend-requests` | Yes | Yes | `FriendRequestController@index` | List received requests |
| PUT | `/friend-requests/{id}/accept` | Yes | Yes | `FriendRequestController@accept` | Accept request |
| PUT | `/friend-requests/{id}/decline` | Yes | Yes | `FriendRequestController@decline` | Decline request |
| GET | `/friends` | Yes | Yes | `FriendController@index` | List friends |
| DELETE | `/friends/{user}` | Yes | Yes | `FriendController@destroy` | Remove friend |
| GET | `/messages/{user}` | Yes | Yes | `MessageController@index` | Get messages with user |
| POST | `/messages/{user}` | Yes | Yes | `MessageController@store` | Send message to user |

#### Middleware Stack

- `auth:sanctum` — Validates Sanctum API token
- `verified` — Custom middleware checking `email_verified_at` is not null; returns 403 if unverified

#### Controllers


**AuthController**
- `register(RegisterRequest)` — Validates input, creates user, sends verification email, returns `UserResource` with 201
- `login(LoginRequest)` — Validates credentials, creates Sanctum token, returns token + `UserResource`
- `logout(Request)` — Revokes current token via `$request->user()->currentAccessToken()->delete()`

**VerificationController**
- `verify(EmailVerificationRequest)` — Marks user as verified via `markEmailAsVerified()`, returns success
- `resend(Request)` — Sends new verification notification via `$user->sendEmailVerificationNotification()`

**UserController**
- `index(Request)` — Returns paginated active users (excluding self), supports `?name=` filter with `LIKE %name%`, supports `?page=` and `?per_page=` (default 15)

**FriendRequestController**
- `store(FriendRequestStoreRequest)` — Validates target exists, is active, no existing relationship, not self; creates pending request
- `index(Request)` — Returns received pending friend requests with sender details
- `accept(FriendRequest)` — Creates friendship, deletes request
- `decline(FriendRequest)` — Deletes request

**FriendController**
- `index(Request)` — Returns paginated friends list
- `destroy(User)` — Finds and deletes friendship row, returns 200

**MessageController**
- `index(User)` — Validates friendship exists (403 if not), returns paginated messages ordered by `created_at` desc
- `store(MessageStoreRequest, User)` — Validates friendship exists, validates body not empty, creates message, returns `MessageResource` with 201

#### Form Request Classes

- `RegisterRequest` — name: required|string|max:255, email: required|email|unique:users, password: required|string|min:8|confirmed
- `LoginRequest` — email: required|email, password: required|string
- `FriendRequestStoreRequest` — recipient_id: required|exists:users,id + custom rules (not self, target is active, no existing relationship)
- `MessageStoreRequest` — body: required|string|max:5000

#### API Resource Classes

- `UserResource` — id, name, email, email_verified_at, created_at
- `FriendRequestResource` — id, sender (UserResource), created_at
- `FriendshipResource` — id, friend (UserResource), created_at
- `MessageResource` — id, sender_id, recipient_id, body, created_at
- `PaginatedCollection` — wraps paginated results with meta: { current_page, last_page, per_page, total }

### Frontend Components

#### Pinia Stores

**useAuthStore**
```typescript
interface AuthState {
  token: string | null
  user: User | null
}
// Actions: login(), register(), logout(), fetchUser(), resendVerification()
// Getters: isAuthenticated, isVerified, userName
```

**useUserStore**
```typescript
interface UserState {
  users: User[]
  pagination: PaginationMeta
  nameFilter: string
}
// Actions: fetchUsers(page?, perPage?, name?)
```

**useFriendStore**
```typescript
interface FriendState {
  friends: User[]
  friendRequests: FriendRequest[]
  pagination: PaginationMeta
}
// Actions: fetchFriends(), fetchFriendRequests(), sendFriendRequest(userId),
//          acceptRequest(id), declineRequest(id), removeFriend(userId)
```

**useMessageStore**
```typescript
interface MessageState {
  conversations: Record<number, Message[]>
  pagination: Record<number, PaginationMeta>
}
// Actions: fetchMessages(userId, page?), sendMessage(userId, body)
```

#### Vue Router Configuration

```typescript
const routes = [
  { path: '/login', component: LoginView, meta: { guest: true } },
  { path: '/register', component: RegisterView, meta: { guest: true } },
  { path: '/verify-email', component: VerifyEmailView, meta: { requiresAuth: true } },
  { path: '/users', component: UserListView, meta: { requiresAuth: true, requiresVerified: true } },
  { path: '/friends', component: FriendManagementView, meta: { requiresAuth: true, requiresVerified: true } },
  { path: '/messages/:userId?', component: MessagingView, meta: { requiresAuth: true, requiresVerified: true } },
  { path: '/', redirect: '/messages' },
]
```

**Route Guards:**
- `beforeEach` navigation guard checks `meta.requiresAuth` → redirect to `/login` if no token
- Checks `meta.guest` → redirect to `/messages` if authenticated
- Checks `meta.requiresVerified` → redirect to `/verify-email` if authenticated but unverified

#### Axios Configuration

```typescript
// frontend/src/lib/axios.ts
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
})

api.interceptors.request.use((config) => {
  const auth = useAuthStore()
  if (auth.token) {
    config.headers.Authorization = `Bearer ${auth.token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      const auth = useAuthStore()
      auth.logout() // clears token, redirects to login
    }
    return Promise.reject(error)
  }
)
```

#### View Components

| View | Route | Description |
|------|-------|-------------|
| `LoginView` | `/login` | Email/password form, error display, link to register |
| `RegisterView` | `/register` | Name/email/password/confirm form, field-level errors, link to login |
| `VerifyEmailView` | `/verify-email` | Verification notice, resend button with success feedback |
| `UserListView` | `/users` | Paginated user list, name filter with 300ms debounce, send request buttons |
| `FriendManagementView` | `/friends` | Friends list with remove buttons, pending requests with accept/decline |
| `MessagingView` | `/messages/:userId?` | Friend selector sidebar, message history, compose input, load more |
| `AppLayout` | — | Nav bar with links, user name display, logout button, responsive |


### Docker Compose Services

| Service | Image/Build | Ports | Volumes | Purpose |
|---------|-------------|-------|---------|---------|
| `nginx` | `nginx:alpine` | `80:80` | `./docker/nginx/default.conf` | Reverse proxy |
| `backend` | Build `./backend/Dockerfile` | `9000` (internal) | `./backend:/var/www/html` | PHP-FPM + Laravel |
| `frontend` | Build `./frontend/Dockerfile` | `5173` (internal) | `./frontend:/app`, `/app/node_modules` | Vite dev server |
| `db` | `mysql:8.0` | `3306:3306` | `db_data:/var/lib/mysql` | MySQL database |
| `phpmyadmin` | `phpmyadmin:latest` | `8080:80` | — | DB management UI |
| `mailpit` | `axllent/mailpit` | `8025:8025`, `1025:1025` | — | Email capture |

Named volume: `db_data` for MySQL persistence.

#### Nginx Configuration

```nginx
server {
    listen 80;
    server_name localhost;

    # API requests → backend PHP-FPM
    location /api {
        try_files $uri $uri/ /index.php?$query_string;
        # fastcgi_pass backend:9000 with standard Laravel fastcgi params
    }

    # Email verification routes (handled by Laravel)
    location /email/verify {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # All other requests → Vite dev server
    location / {
        proxy_pass http://frontend:5173;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_set_header Host $host;
    }
}
```

#### Backend Dockerfile (`backend/Dockerfile`)

```dockerfile
FROM php:8.3-fpm
RUN apt-get update && apt-get install -y \
    libpng-dev libonig-dev libxml2-dev zip unzip git curl \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --optimize-autoloader
```

#### Frontend Dockerfile (`frontend/Dockerfile`)

```dockerfile
FROM node:20-alpine
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY . .
EXPOSE 5173
CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0"]
```

## Data Models

### Entity Relationship Diagram

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        timestamps created_at
        timestamps updated_at
    }

    FRIEND_REQUESTS {
        bigint id PK
        bigint sender_id FK
        bigint recipient_id FK
        timestamps created_at
        timestamps updated_at
    }

    FRIENDSHIPS {
        bigint id PK
        bigint user_id FK
        bigint friend_id FK
        timestamps created_at
        timestamps updated_at
    }

    MESSAGES {
        bigint id PK
        bigint sender_id FK
        bigint recipient_id FK
        text body
        timestamps created_at
        timestamps updated_at
    }

    USERS ||--o{ FRIEND_REQUESTS : "sends"
    USERS ||--o{ FRIEND_REQUESTS : "receives"
    USERS ||--o{ FRIENDSHIPS : "has"
    USERS ||--o{ MESSAGES : "sends"
    USERS ||--o{ MESSAGES : "receives"
```

### Database Tables

#### `users` table
| Column | Type | Constraints |
|--------|------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT |
| name | VARCHAR(255) | NOT NULL |
| email | VARCHAR(255) | NOT NULL, UNIQUE |
| email_verified_at | TIMESTAMP | NULLABLE |
| password | VARCHAR(255) | NOT NULL |
| remember_token | VARCHAR(100) | NULLABLE |
| created_at | TIMESTAMP | NULLABLE |
| updated_at | TIMESTAMP | NULLABLE |

Uses Laravel's default `users` migration with `MustVerifyEmail` interface on the model.

#### `friend_requests` table
| Column | Type | Constraints |
|--------|------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT |
| sender_id | BIGINT UNSIGNED | FK → users.id, ON DELETE CASCADE |
| recipient_id | BIGINT UNSIGNED | FK → users.id, ON DELETE CASCADE |
| created_at | TIMESTAMP | NULLABLE |
| updated_at | TIMESTAMP | NULLABLE |

Unique composite index on `(sender_id, recipient_id)`.

#### `friendships` table
| Column | Type | Constraints |
|--------|------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT |
| user_id | BIGINT UNSIGNED | FK → users.id, ON DELETE CASCADE |
| friend_id | BIGINT UNSIGNED | FK → users.id, ON DELETE CASCADE |
| created_at | TIMESTAMP | NULLABLE |
| updated_at | TIMESTAMP | NULLABLE |

Unique composite index on `(user_id, friend_id)`. A single row represents a mutual friendship. When querying friends for a user, query where `user_id = $id OR friend_id = $id`.

Design decision: A single row per friendship (rather than two reciprocal rows) reduces storage and avoids consistency issues. The trade-off is slightly more complex queries, but Eloquent scopes handle this cleanly.

#### `messages` table
| Column | Type | Constraints |
|--------|------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT |
| sender_id | BIGINT UNSIGNED | FK → users.id, ON DELETE CASCADE |
| recipient_id | BIGINT UNSIGNED | FK → users.id, ON DELETE CASCADE |
| body | TEXT | NOT NULL |
| created_at | TIMESTAMP | NULLABLE |
| updated_at | TIMESTAMP | NULLABLE |

Index on `(sender_id, recipient_id, created_at)` for efficient conversation queries.

### Eloquent Relationships

```php
// User model
class User extends Authenticatable implements MustVerifyEmail
{
    public function sentFriendRequests(): HasMany // → FriendRequest (sender_id)
    public function receivedFriendRequests(): HasMany // → FriendRequest (recipient_id)
    public function sentMessages(): HasMany // → Message (sender_id)
    public function receivedMessages(): HasMany // → Message (recipient_id)

    // Friends via scope-based query on friendships table
    public function friends(): Builder // WHERE user_id = $id OR friend_id = $id
    public function isFriendWith(User $user): bool
    public function isActive(): bool // email_verified_at !== null
}
```

### Frontend TypeScript Interfaces

```typescript
interface User {
  id: number
  name: string
  email: string
  email_verified_at: string | null
  created_at: string
}

interface FriendRequest {
  id: number
  sender: User
  created_at: string
}

interface Message {
  id: number
  sender_id: number
  recipient_id: number
  body: string
  created_at: string
}

interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

interface PaginatedResponse<T> {
  data: T[]
  meta: PaginationMeta
}
```


## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Valid registration creates a user

*For any* valid name (non-empty string), valid email (unique, properly formatted), and valid password (8+ characters), submitting a registration request should return a 201 status code and a response containing the user's name and email.

**Validates: Requirements 1.1**

### Property 2: Invalid registration inputs are rejected

*For any* registration request with an invalid email format, a password shorter than 8 characters, or a missing name, the API should return a 422 status code with a JSON error body containing field-level error keys corresponding to the invalid fields.

**Validates: Requirements 1.2, 1.3, 1.4, 1.5**

### Property 3: Duplicate email registration is rejected

*For any* existing user email, a second registration request with that same email should return a 422 status code with an error on the email field.

**Validates: Requirements 1.2**

### Property 4: Email verification activates a user

*For any* unverified user with a valid verification link, clicking the verification endpoint should set `email_verified_at` to a non-null value, making the user an Active_User.

**Validates: Requirements 2.2**

### Property 5: Invalid verification links are rejected

*For any* verification request with a tampered hash or non-existent user ID, the API should return a 403 status code and the user should remain unverified.

**Validates: Requirements 2.3**

### Property 6: Unverified users are restricted from protected endpoints

*For any* unverified (Inactive) user and *for any* endpoint that requires verification (users, friends, friend-requests, messages), the API should return a 403 status code.

**Validates: Requirements 2.5**

### Property 7: Valid credentials return a token

*For any* registered user with correct email and password, a login request should return a non-empty authentication token string and the user's details.

**Validates: Requirements 3.1**

### Property 8: Invalid credentials are rejected

*For any* login request where the email does not match a registered user or the password is incorrect, the API should return a 401 status code.

**Validates: Requirements 3.2**

### Property 9: Logout invalidates the token

*For any* authenticated user, after a successful logout request, using the same token on any protected endpoint should return a 401 status code.

**Validates: Requirements 3.3**

### Property 10: Unauthenticated requests are rejected

*For any* protected endpoint and *for any* request without a valid Bearer token, the API should return a 401 status code.

**Validates: Requirements 3.5**

### Property 11: User list excludes self and inactive users

*For any* active user requesting the user list, the response should never contain the requesting user's own record, and every returned user should have a non-null `email_verified_at`.

**Validates: Requirements 4.1**

### Property 12: User name filter returns matching results

*For any* name filter string, every user returned in the filtered user list should have a name that contains the filter string (case-insensitive).

**Validates: Requirements 4.2**

### Property 13: Paginated responses include valid metadata

*For any* paginated endpoint response (users, friends, messages), the response should include `current_page`, `last_page`, `per_page`, and `total` fields, where `current_page <= last_page`, `per_page > 0`, `total >= 0`, and the number of items in `data` is `<= per_page`.

**Validates: Requirements 4.3, 4.4, 7.3, 10.2**

### Property 14: Friend request between valid users succeeds

*For any* two distinct active users with no existing friend request or friendship between them, sending a friend request should return a 201 status code and create a pending request record.

**Validates: Requirements 5.1**

### Property 15: Friend request to inactive user is rejected

*For any* active user sending a friend request to an inactive (unverified) user, the API should return a 422 status code.

**Validates: Requirements 5.2**

### Property 16: Duplicate friend request is rejected

*For any* user pair where a pending friend request or confirmed friendship already exists, sending a new friend request should return a 409 status code.

**Validates: Requirements 5.3**

### Property 17: Accepting a friend request creates mutual friendship

*For any* pending friend request, when the recipient accepts it, both users should appear in each other's friend lists, and the friend request should no longer exist.

**Validates: Requirements 6.1**

### Property 18: Declining a friend request removes it without creating friendship

*For any* pending friend request, when the recipient declines it, the request should be removed and neither user should appear in the other's friend list.

**Validates: Requirements 6.2**

### Property 19: Only the recipient can respond to a friend request

*For any* pending friend request and *for any* user who is not the recipient, attempting to accept or decline should return a 403 status code.

**Validates: Requirements 6.3**

### Property 20: Removing a friendship is mutual and preserves messages

*For any* confirmed friendship with existing messages, removing the friendship should cause both users to no longer appear in each other's friend lists, while the message count between them remains unchanged.

**Validates: Requirements 8.1, 8.3**

### Property 21: Messages can only be sent between friends

*For any* pair of users, sending a message should succeed (201) if and only if a friendship exists between them; otherwise it should return 403.

**Validates: Requirements 9.1, 9.2**

### Property 22: Empty message body is rejected

*For any* string that is empty or composed entirely of whitespace, sending it as a message body should return a 422 status code.

**Validates: Requirements 9.3**

### Property 23: Message responses contain all required fields

*For any* message in an API response, the response should include `sender_id`, `recipient_id`, `body`, and `created_at` fields, and the body should match what was sent.

**Validates: Requirements 9.4, 10.4**

### Property 24: Messages are returned in reverse chronological order

*For any* pair of friends with multiple messages, requesting the message history should return messages where each message's `created_at` is greater than or equal to the next message's `created_at` in the list.

**Validates: Requirements 10.1**

### Property 25: Non-friends cannot read each other's messages

*For any* pair of users without a friendship, requesting the message history should return a 403 status code.

**Validates: Requirements 10.3**

### Property 26: All API responses are JSON with field-level validation errors

*For any* API endpoint response, the Content-Type should be `application/json`. *For any* 422 validation error response, the body should contain an `errors` object with keys corresponding to the invalid field names.

**Validates: Requirements 11.1, 11.3**

### Property 27: Frontend route guards enforce authentication state

*For any* protected route, an unauthenticated user should be redirected to `/login`. *For any* guest-only route (`/login`, `/register`), an authenticated user should be redirected to the main application view.

**Validates: Requirements 22.1, 22.2**

### Property 28: Frontend route guards enforce verification state

*For any* route requiring verification and *for any* authenticated but unverified user, navigation should redirect to the email verification notice view.

**Validates: Requirements 22.3**

### Property 29: 401 responses clear auth state

*For any* API response with a 401 status code intercepted by the Axios interceptor, the authentication token should be cleared from the Pinia auth store and the user should be redirected to the login view.

**Validates: Requirements 22.4**

### Property 30: Frontend displays field-level validation errors

*For any* set of field-level validation errors returned by the API, the frontend form should display each error message adjacent to its corresponding form field.

**Validates: Requirements 16.3**

### Property 31: Debounced user search

*For any* sequence of rapid keystrokes in the user name filter input, the frontend should only send one API request after 300 milliseconds of inactivity, not one per keystroke.

**Validates: Requirements 19.3**

### Property 32: Message display includes sender, body, and timestamp

*For any* message rendered in the conversation view, the display should include the sender's name, the message body text, and a formatted timestamp.

**Validates: Requirements 21.6**

## Error Handling

### Backend Error Handling

| Scenario | HTTP Status | Response Format |
|----------|-------------|-----------------|
| Validation failure | 422 | `{ "message": "...", "errors": { "field": ["error message"] } }` |
| Invalid credentials | 401 | `{ "message": "Invalid credentials." }` |
| Unauthenticated | 401 | `{ "message": "Unauthenticated." }` |
| Unverified user | 403 | `{ "message": "Your email address is not verified." }` |
| Forbidden action | 403 | `{ "message": "Descriptive reason." }` |
| Resource not found | 404 | `{ "message": "Resource not found." }` |
| Conflict (duplicate) | 409 | `{ "message": "Descriptive conflict reason." }` |
| Server error | 500 | `{ "message": "Server error." }` (no stack trace in production) |

Laravel's exception handler will be configured to always return JSON for `/api/*` routes by checking `$request->expectsJson()` or by using `Accept: application/json` header handling.

### Frontend Error Handling

**Axios Interceptor Strategy:**
- **401 responses**: Clear auth token from Pinia store, redirect to `/login`
- **422 responses**: Pass error body to the calling component for field-level display
- **500 responses**: Show a global toast/notification: "Something went wrong. Please try again."
- **Network errors** (no response): Show notification: "Connection error. Please check your internet."

**Vue Error Boundary:**
- Use `app.config.errorHandler` to catch unhandled component errors
- Display a fallback error message component instead of a blank screen
- Log the error to console in development

**Form Error Display Pattern:**
Each form component will maintain a reactive `errors` object. On 422 responses, the `errors` object is populated from `error.response.data.errors`. Each form field renders its errors via a shared `<FieldError :errors="errors" field="fieldName" />` component.

