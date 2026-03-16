# Design Document: HTTPS Setup for Local Development

## Overview

This design migrates the Chat API development environment from HTTP to HTTPS by configuring TLS termination at the Nginx reverse proxy. A self-signed certificate is generated via a helper script, mounted into the Nginx container, and used to serve all traffic over HTTPS on port 443. The Laravel backend is configured to trust the proxy's `X-Forwarded-Proto` header so that URL generation, session cookies, and Sanctum authentication work correctly. The Vite frontend dev server continues to run over HTTP internally, with Nginx proxying HTTPS traffic to it. HTTP requests on port 80 are redirected to HTTPS with a 301.

No application code changes are needed in controllers, routes, or Vue components. The changes are purely infrastructure and configuration.

## Architecture

```mermaid
graph LR
    Browser -->|HTTPS :443| Nginx
    Browser -->|HTTP :80| Nginx
    Nginx -->|301 redirect| Browser
    Nginx -->|FastCGI :9000| Backend[Laravel PHP-FPM]
    Nginx -->|HTTP :5173| Frontend[Vite Dev Server]
    Nginx -.->|X-Forwarded-Proto: https| Backend
```

The architecture remains the same single-entrypoint reverse proxy pattern. The only change is that Nginx now listens on port 443 with TLS, and port 80 becomes a redirect-only server block.

### Key Design Decisions

1. **TLS termination at Nginx only** — The backend and frontend containers continue to communicate over plain HTTP/FastCGI internally. This avoids certificate complexity inside application containers and matches production patterns where a load balancer or reverse proxy handles TLS.

2. **Self-signed certificate via OpenSSL CLI** — No dependency on mkcert or other third-party tools. OpenSSL is universally available. The script generates a cert with SANs for `localhost` and `127.0.0.1`.

3. **Certificates excluded from version control** — The `docker/nginx/certs/` directory is gitignored. A generation script is committed so any developer can recreate the cert.

4. **Laravel trusts proxies via middleware configuration** — Laravel 12 uses `Illuminate\Http\Middleware\TrustProxies` which is included by default. We configure it to trust all proxies (the Docker network) so `X-Forwarded-Proto` is respected.

## Components and Interfaces

### 1. Certificate Generation Script

**File:** `docker/nginx/certs/generate-cert.sh`

A bash script that:
- Creates the `docker/nginx/certs/` directory if it doesn't exist
- Generates a 2048-bit RSA private key (`server.key`)
- Generates a self-signed X.509 certificate (`server.crt`) valid for 365 days
- Uses `localhost` as CN with SANs: `DNS:localhost`, `IP:127.0.0.1`
- Prints instructions for trusting the cert on macOS, Linux, and Windows

### 2. Nginx Configuration

**File:** `docker/nginx/default.conf`

Replaces the current single HTTP server block with two blocks:

**Port 80 (HTTP) — Redirect only:**
```nginx
server {
    listen 80;
    server_name localhost;
    return 301 https://$host$request_uri;
}
```

**Port 443 (HTTPS) — Main server:**
```nginx
server {
    listen 443 ssl;
    server_name localhost;

    ssl_certificate     /etc/nginx/certs/server.crt;
    ssl_certificate_key /etc/nginx/certs/server.key;
    ssl_protocols       TLSv1.2 TLSv1.3;

    root /var/www/html/public;
    index index.php;

    # API + email verification → backend FastCGI
    location /api { ... }
    location /email/verify { ... }
    location ~ \.php$ {
        fastcgi_pass backend:9000;
        fastcgi_param X_FORWARDED_PROTO https;
        # ... existing fastcgi_params
    }

    # Everything else → Vite dev server
    location / {
        proxy_pass http://frontend:5173;
        proxy_set_header X-Forwarded-Proto https;
        # ... existing proxy headers + WebSocket upgrade
    }
}
```

### 3. Docker Compose Changes

**File:** `docker-compose.yml`

Changes to the `nginx` service:
- Add port mapping: `"${APP_SSL_PORT:-443}:443"`
- Add volume mount: `./docker/nginx/certs:/etc/nginx/certs:ro`
- Keep existing port 80 mapping for HTTP redirect

### 4. Laravel Backend Configuration

**Files:** `backend/.env.example`, `backend/bootstrap/app.php`

- `APP_URL` changes from `http://localhost` to `https://localhost`
- Add `SESSION_SECURE_COOKIE=true` to `.env.example`
- Add `SANCTUM_STATEFUL_DOMAINS` with `localhost,localhost:443` to `.env.example`
- Configure `TrustProxies` middleware in `bootstrap/app.php` to trust all proxies (`*`) so the `X-Forwarded-Proto: https` header from Nginx is respected

### 5. Root Environment File

**File:** `.env.example`

- Add `APP_SSL_PORT=443` variable

### 6. Gitignore Updates

**File:** `docker/nginx/certs/.gitignore`

Ignore all files except the generation script:
```
*
!.gitignore
!generate-cert.sh
```

### 7. Frontend Vite Configuration

**No changes required.** The Vite dev server continues to serve HTTP on port 5173 internally. Nginx proxies HTTPS to it. The existing WebSocket upgrade headers in the Nginx config already support HMR through the proxy. The `VITE_API_URL` remains `/api` (relative path), so API requests naturally go through the HTTPS proxy.

The Vite HMR client in the browser connects back to the same origin (`https://localhost`), and Nginx's existing `Upgrade`/`Connection` headers forward the WebSocket to Vite.

## Data Models

No database schema changes are required. This feature is purely infrastructure configuration.

The only data artifacts are:
- **server.key** — PEM-encoded RSA 2048-bit private key (generated, not committed)
- **server.crt** — PEM-encoded X.509 self-signed certificate (generated, not committed)

Environment variables added/changed:

| Variable | File | Old Value | New Value |
|---|---|---|---|
| `APP_SSL_PORT` | `.env.example` | _(new)_ | `443` |
| `APP_URL` | `backend/.env.example` | `http://localhost` | `https://localhost` |
| `SESSION_SECURE_COOKIE` | `backend/.env.example` | _(new)_ | `true` |
| `SANCTUM_STATEFUL_DOMAINS` | `backend/.env.example` | _(new)_ | `localhost,localhost:443` |


## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

This feature is primarily infrastructure configuration (Nginx, Docker Compose, environment variables, shell scripts). Most acceptance criteria are static configuration checks or integration-level verifications rather than properties over generated inputs. Two criteria qualify as universally quantified properties:

### Property 1: HTTP to HTTPS redirect preserves path and query string

*For any* HTTP request path and query string, when sent to Nginx on port 80, the response shall be a 301 redirect to the same path and query string under the `https://` scheme.

**Validates: Requirements 2.3, 6.1, 6.2**

### Property 2: Backend URL generation uses HTTPS scheme

*For any* named route in the Laravel application, when the backend generates a URL (via `url()`, `route()`, or `URL::to()`), the resulting URL shall use the `https://` scheme when `APP_URL` is set to `https://localhost` and the request includes `X-Forwarded-Proto: https`.

**Validates: Requirements 4.5**

## Error Handling

### Certificate Generation Errors

- The `generate-cert.sh` script shall check if OpenSSL is installed and exit with a clear error message if not found.
- If the certificate files already exist, the script shall prompt or warn before overwriting.

### Nginx Startup Errors

- If the certificate files are missing when Nginx starts, the container will fail to start. The `docker-compose.yml` does not add a health check for this — the developer will see the Nginx error log indicating the missing cert files.
- The README/script output will instruct developers to run the generation script before `docker compose up`.

### Browser Certificate Warnings

- Self-signed certificates will trigger browser warnings unless trusted locally. The generation script output documents how to trust the cert on each OS. This is expected behavior, not an error.

### Proxy Trust Misconfiguration

- If `TrustProxies` is not configured correctly, Laravel will not detect HTTPS, causing:
  - Session cookies not being set (secure flag mismatch)
  - Generated URLs using `http://` instead of `https://`
  - Sanctum authentication failures
- The design mitigates this by explicitly configuring trusted proxies to `*` in `bootstrap/app.php`.

## Testing Strategy

> **Note:** Per project policy, no automated tests are written for this project. The correctness properties above serve as documentation of what should hold true and can guide manual verification.

### Manual Verification Checklist

1. **Certificate generation**: Run `docker/nginx/certs/generate-cert.sh` and verify `server.key` and `server.crt` are created with correct properties (2048-bit key, 365-day validity, localhost SANs).

2. **HTTPS access**: Navigate to `https://localhost` and verify the application loads (with expected browser cert warning if not trusted).

3. **HTTP redirect**: Navigate to `http://localhost` and verify a 301 redirect to `https://localhost`. Test with various paths like `http://localhost/api/users` to confirm path preservation.

4. **TLS protocol**: Use `openssl s_client -connect localhost:443 -tls1_1` to verify TLS 1.1 is rejected, and `-tls1_2` / `-tls1_3` succeed.

5. **Backend HTTPS detection**: Verify that email verification links generated by Laravel use `https://` URLs.

6. **Session cookies**: In browser dev tools, verify the session cookie has the `Secure` flag set.

7. **Sanctum authentication**: Log in via the SPA and verify that authenticated API requests work correctly over HTTPS.

8. **HMR**: Edit a Vue component and verify Hot Module Replacement updates the browser without a full page reload.

9. **Gitignore**: Verify `git status` does not show `server.key` or `server.crt` as untracked files.
