# Chat Application

A full-stack chat application built with Laravel 11+ and Vue 3, featuring user registration with email verification, mutual friendship management, and text messaging between friends.

## Prerequisites

- [Docker](https://www.docker.com/) & [Docker Compose](https://docs.docker.com/compose/)
- Git

The Docker environment includes all runtime dependencies (PHP 8.3+, Node.js 20+, MySQL 8.0), so you don't need them installed locally.

## Quick Start

1. **Clone the repository**

   ```bash
   git clone <repository-url>
   cd chat-app
   ```

2. **Set up environment files**

   ```bash
   cp .env.example .env
   cp backend/.env.example backend/.env
   ```

   The root `.env` is used by Docker Compose (ports, DB credentials). The `backend/.env` is for Laravel. Do not commit either `.env` file.

3. **Build and start all containers**

   ```bash
   docker compose up --build -d
   ```

4. **Generate Laravel application key**

   ```bash
   docker compose exec backend php artisan key:generate
   ```

5. **Run database migrations and seed data**

   ```bash
   docker compose exec backend php artisan migrate --seed
   ```

6. **Generate the HTTPS certificate** (first time only)

   ```bash
   bash docker/nginx/certs/generate-cert.sh
   ```

7. **Open the application** at [https://localhost](https://localhost)

## Services & URLs

| Service    | URL                          | Description                    |
|------------|------------------------------|--------------------------------|
| App        | https://localhost             | Main application (HTTPS)       |
| phpMyAdmin | http://localhost:8080         | Database management UI         |
| Mailpit    | http://localhost:8025         | Email capture UI               |

Ports are configurable via the root `.env` file (`APP_PORT`, `APP_SSL_PORT`, `PMA_PORT`, `MAILPIT_UI_PORT`). HTTP requests on port 80 auto-redirect to HTTPS.

## Test User Credentials

All seeded users share the password: `password`

| Name             | Email                | Status     |
|------------------|----------------------|------------|
| Alice Johnson    | test@example.com     | Active     |
| Bob Smith        | bob@example.com      | Active     |
| Charlie Brown    | charlie@example.com  | Active     |
| Diana Prince     | diana@example.com    | Active     |
| Eve Davis        | eve@example.com      | Active     |
| Frank Unverified | frank@example.com    | Unverified |
| Grace Unverified | grace@example.com    | Unverified |

Seeded relationships:
- Alice ↔ Bob, Alice ↔ Charlie, Bob ↔ Diana, Charlie ↔ Eve (friendships)
- Diana → Alice, Eve → Bob (pending friend requests)
- Sample message conversations between friends

To re-seed the database (drops all tables first):

```bash
docker compose exec backend php artisan migrate:fresh --seed
```

## API Endpoints

All API endpoints are prefixed with `/api/v1`. Protected endpoints require a `Bearer` token in the `Authorization` header.

### Authentication

| Method | Endpoint                      | Auth | Description              |
|--------|-------------------------------|------|--------------------------|
| POST   | `/api/v1/register`            | No   | Register a new user      |
| POST   | `/api/v1/login`               | No   | Login, receive token     |
| POST   | `/api/v1/logout`              | Yes  | Revoke current token     |
| GET    | `/api/v1/user`                | Yes  | Get authenticated user   |
| GET    | `/api/v1/email/verify/{id}/{hash}` | No | Verify email (signed URL)|
| POST   | `/api/v1/email/resend`        | Yes  | Resend verification email|

### Account (GDPR)

| Method | Endpoint           | Auth | Description                                    |
|--------|--------------------|------|------------------------------------------------|
| GET    | `/api/v1/user/export` | Yes  | Export your data (data portability)            |
| DELETE | `/api/v1/user`     | Yes  | Delete account (requires `password` in body)   |

### Users

| Method | Endpoint         | Auth | Verified | Description                     |
|--------|------------------|------|----------|---------------------------------|
| GET    | `/api/v1/users`  | Yes  | Yes      | List active users (paginated)   |

Query parameters: `?name=` (filter), `?page=`, `?per_page=` (default 15)

### Friend Requests

| Method | Endpoint                                | Auth | Verified | Description           |
|--------|-----------------------------------------|------|----------|-----------------------|
| POST   | `/api/v1/friend-requests`              | Yes  | Yes      | Send friend request   |
| GET    | `/api/v1/friend-requests`              | Yes  | Yes      | List received requests|
| PUT    | `/api/v1/friend-requests/{id}/accept`   | Yes  | Yes      | Accept request        |
| PUT    | `/api/v1/friend-requests/{id}/decline`  | Yes  | Yes      | Decline request       |

### Friends

| Method | Endpoint                  | Auth | Verified | Description      |
|--------|---------------------------|------|----------|------------------|
| GET    | `/api/v1/friends`         | Yes  | Yes      | List friends     |
| DELETE | `/api/v1/friends/{user}`  | Yes  | Yes      | Remove friend    |

### Messages

| Method | Endpoint                   | Auth | Verified | Description              |
|--------|----------------------------|------|----------|--------------------------|
| GET    | `/api/v1/messages/{user}`  | Yes  | Yes      | Get messages with user   |
| POST   | `/api/v1/messages/{user}`  | Yes  | Yes      | Send message to user     |

## Example API Requests

### Register

```bash
curl -X POST https://localhost/api/v1/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name": "John Doe", "email": "john@example.com", "password": "Password1!", "password_confirmation": "Password1!"}'
```

### Login

```bash
curl -X POST https://localhost/api/v1/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email": "test@example.com", "password": "password"}'
```

### List Users (authenticated)

```bash
curl https://localhost/api/v1/users?name=bob \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Send Friend Request

```bash
curl -X POST https://localhost/api/v1/friend-requests \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{"recipient_id": 2}'
```

### Send Message

```bash
curl -X POST https://localhost/api/v1/messages/2 \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{"body": "Hello there!"}'
```

**Tips for running the examples:**

- **Self-signed certificate:** Add `-k` (or `--insecure`) to curl so it accepts the local HTTPS certificate, e.g. `curl -k -X POST ...`
- **Windows PowerShell:** PowerShell alters JSON in `-d`, so use `cmd` to run curl: `cmd /c 'curl.exe -k ... -d "{\"email\": \"test@example.com\", \"password\": \"password\"}"'`
- **Send Message:** The recipient must be a friend of the authenticated user. With the seeded data, Alice (test@example.com) is friends with Bob (id 2).

## Data Handling (GDPR)

The application supports GDPR rights for data portability and erasure:

- **Data export** (right to data portability): `GET /api/v1/user/export` returns a JSON export of your profile, friends, messages, and friend requests.
- **Account deletion** (right to erasure): `DELETE /api/v1/user` permanently deletes your account and all associated data. Requires your current password in the request body: `{"password": "your_password"}`.

Data retention: User data is retained until the account is deleted. Session and password reset tokens are removed when the account is deleted. Message and friendship data is cascade-deleted with the user.

## HTTPS Setup

The development environment uses HTTPS with a self-signed certificate terminated at the Nginx reverse proxy. HTTP requests on port 80 are automatically redirected to HTTPS (301).

### Generate the certificate

```bash
bash docker/nginx/certs/generate-cert.sh
```

This creates `server.key` and `server.crt` inside `docker/nginx/certs/`. These files are gitignored — each developer generates their own.

### Trust the certificate (optional, removes browser warnings)

**macOS:**
```bash
sudo security add-trusted-cert -d -r trustRoot \
  -k /Library/Keychains/System.keychain docker/nginx/certs/server.crt
```

**Linux (Debian/Ubuntu):**
```bash
sudo cp docker/nginx/certs/server.crt /usr/local/share/ca-certificates/localhost.crt
sudo update-ca-certificates
```

**Windows (PowerShell as Administrator):**
```powershell
certutil -addstore -f "ROOT" docker\nginx\certs\server.crt
```

### HTTPS port

The HTTPS port defaults to `443` and is configurable via `APP_SSL_PORT` in the root `.env` file.

## Common Docker Commands

```bash
# Start all services
docker compose up -d

# Stop all services
docker compose down

# View logs
docker compose logs -f

# Run artisan commands
docker compose exec backend php artisan <command>

# Run npm commands
docker compose exec frontend npm <command>

# Access MySQL CLI
docker compose exec db mysql -u chat_user -psecret chat_app
```

## Environment Configuration

### Root `.env`

Controls Docker Compose service ports and shared database credentials. See `.env.example` for all available variables.

### `backend/.env`

Laravel-specific configuration including app key, database connection, mail settings, and more. See `backend/.env.example` for the template.

Key settings:
- `DB_HOST=db` — points to the MySQL Docker service
- `MAIL_HOST=mailpit` — routes emails to Mailpit for capture
- `MAIL_PORT=1025` — Mailpit SMTP port
