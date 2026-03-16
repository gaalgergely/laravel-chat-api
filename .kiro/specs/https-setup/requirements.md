# Requirements Document

## Introduction

This feature migrates the Chat API application from HTTP to HTTPS for local development. The Nginx reverse proxy will terminate TLS using a self-signed certificate, and all related services (Laravel backend, Vue frontend, Sanctum authentication) will be updated to operate over HTTPS. The goal is to ensure secure communication between the browser and the application during development, matching production-like behavior.

## Glossary

- **Nginx_Proxy**: The Nginx reverse proxy container that terminates TLS and routes requests to the Backend and Frontend services.
- **Backend**: The Laravel PHP-FPM application serving the JSON API under `/api`.
- **Frontend**: The Vue 3 SPA served by the Vite development server.
- **TLS_Certificate**: A self-signed X.509 certificate and private key pair used for HTTPS in the development environment.
- **Session_Cookie**: The HTTP cookie used by Laravel to maintain user sessions, configured via `config/session.php`.
- **Sanctum**: Laravel Sanctum, the authentication package managing API tokens and stateful SPA authentication.
- **Docker_Compose**: The container orchestration tool defining and running the multi-container development environment.

## Requirements

### Requirement 1: Self-Signed TLS Certificate Generation

**User Story:** As a developer, I want a self-signed TLS certificate to be available for the development environment, so that Nginx can serve the application over HTTPS.

#### Acceptance Criteria

1. THE TLS_Certificate SHALL consist of a PEM-encoded private key file and a PEM-encoded certificate file stored in the `docker/nginx/certs/` directory.
2. THE TLS_Certificate SHALL be generated for the `localhost` common name with `localhost` and `127.0.0.1` as Subject Alternative Names.
3. THE TLS_Certificate SHALL have a validity period of 365 days.
4. THE TLS_Certificate private key SHALL use a minimum key length of 2048 bits.
5. THE TLS_Certificate files SHALL be excluded from version control via `.gitignore`, with a documented generation command provided in the project README or a helper script.

### Requirement 2: Nginx HTTPS Termination

**User Story:** As a developer, I want Nginx to serve the application over HTTPS, so that all browser-to-server communication is encrypted.

#### Acceptance Criteria

1. THE Nginx_Proxy SHALL listen on port 443 for HTTPS connections using the TLS_Certificate.
2. THE Nginx_Proxy SHALL use TLS 1.2 and TLS 1.3 protocols only.
3. WHEN an HTTP request is received on port 80, THE Nginx_Proxy SHALL redirect the request to the equivalent HTTPS URL with a 301 status code.
4. THE Nginx_Proxy SHALL proxy requests matching `/api` and `/email/verify` paths to the Backend via FastCGI on port 9000.
5. THE Nginx_Proxy SHALL proxy all other requests to the Frontend Vite development server on port 5173.
6. THE Nginx_Proxy SHALL forward the `X-Forwarded-Proto` header with value `https` to the Backend.

### Requirement 3: Docker Compose Configuration Update

**User Story:** As a developer, I want Docker Compose to expose HTTPS ports and mount certificate files, so that the containerized environment supports HTTPS without manual setup.

#### Acceptance Criteria

1. THE Docker_Compose nginx service SHALL expose port 443 mapped to the host via the `APP_SSL_PORT` environment variable with a default of `443`.
2. THE Docker_Compose nginx service SHALL mount the `docker/nginx/certs/` directory into the container at a path accessible by the Nginx configuration.
3. THE Docker_Compose nginx service SHALL continue to expose port 80 for HTTP-to-HTTPS redirection.
4. THE Docker_Compose `.env.example` file SHALL include the `APP_SSL_PORT` variable with a default value of `443`.

### Requirement 4: Laravel Backend HTTPS Configuration

**User Story:** As a developer, I want the Laravel backend to recognize HTTPS connections, so that URL generation, cookies, and Sanctum authentication work correctly over HTTPS.

#### Acceptance Criteria

1. THE Backend `APP_URL` environment variable SHALL use the `https://` scheme (e.g., `https://localhost`).
2. THE Backend SHALL trust the Nginx_Proxy as a proxy so that the `X-Forwarded-Proto` header is respected for HTTPS detection.
3. THE Session_Cookie `secure` attribute SHALL be set to `true` in the backend environment configuration so that cookies are transmitted only over HTTPS.
4. THE Sanctum stateful domains configuration SHALL include `localhost` with the HTTPS port (e.g., `localhost:443`, `localhost`).
5. WHEN the Backend generates URLs (e.g., email verification links), THE Backend SHALL produce URLs with the `https://` scheme.

### Requirement 5: Frontend Vite Configuration

**User Story:** As a developer, I want the Vue frontend development server to work seamlessly behind the HTTPS Nginx proxy, so that Hot Module Replacement and API calls function correctly.

#### Acceptance Criteria

1. THE Frontend Vite development server SHALL continue to serve over HTTP internally on port 5173, with HTTPS terminated at the Nginx_Proxy.
2. THE Frontend Vite HMR (Hot Module Replacement) WebSocket connection SHALL function correctly through the HTTPS Nginx_Proxy.
3. THE Frontend API base URL (`VITE_API_URL`) SHALL remain as a relative path (`/api`) so that requests are routed through the Nginx_Proxy over HTTPS.

### Requirement 6: HTTP to HTTPS Redirection

**User Story:** As a developer, I want all HTTP requests to be automatically redirected to HTTPS, so that no unencrypted connections are accidentally used.

#### Acceptance Criteria

1. WHEN a user navigates to `http://localhost` in a browser, THE Nginx_Proxy SHALL respond with a 301 redirect to `https://localhost`.
2. WHEN a user navigates to `http://localhost/api/any-path`, THE Nginx_Proxy SHALL respond with a 301 redirect to `https://localhost/api/any-path`, preserving the request path and query string.

### Requirement 7: Developer Documentation

**User Story:** As a developer, I want clear instructions for generating the self-signed certificate and trusting it locally, so that I can set up HTTPS without friction.

#### Acceptance Criteria

1. THE project SHALL include a shell script at `docker/nginx/certs/generate-cert.sh` that generates the TLS_Certificate files using OpenSSL.
2. THE project README or the script output SHALL document how to trust the self-signed certificate on macOS, Linux, and Windows to avoid browser security warnings.
3. THE `.env.example` files SHALL document all new or changed environment variables related to HTTPS.
