# Implementation Plan: HTTPS Setup for Local Development

## Overview

Migrate the Docker Compose development environment from HTTP to HTTPS by adding TLS termination at the Nginx reverse proxy. This involves creating a certificate generation script, updating the Nginx config to handle HTTPS and HTTP-to-HTTPS redirects, updating Docker Compose to mount certs and expose port 443, and configuring Laravel to trust the proxy for correct URL generation, cookies, and Sanctum auth.

## Tasks

- [x] 1. Create certificate generation script and gitignore
  - [x] 1.1 Create `docker/nginx/certs/generate-cert.sh` shell script
    - Script must check for OpenSSL availability and exit with error if not found
    - Generate a 2048-bit RSA private key (`server.key`)
    - Generate a self-signed X.509 certificate (`server.crt`) valid for 365 days
    - Use `localhost` as CN with SANs: `DNS:localhost`, `IP:127.0.0.1`
    - Warn before overwriting if cert files already exist
    - Print instructions for trusting the cert on macOS, Linux, and Windows
    - Make the script executable
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 7.1, 7.2_

  - [x] 1.2 Create `docker/nginx/certs/.gitignore` to exclude generated cert files
    - Ignore all files except `.gitignore` and `generate-cert.sh`
    - _Requirements: 1.5_

- [x] 2. Update Nginx configuration for HTTPS termination
  - [x] 2.1 Replace `docker/nginx/default.conf` with dual server block configuration
    - Add port 80 server block that returns 301 redirect to `https://$host$request_uri`
    - Add port 443 SSL server block with `ssl_certificate` and `ssl_certificate_key` pointing to `/etc/nginx/certs/server.crt` and `/etc/nginx/certs/server.key`
    - Set `ssl_protocols TLSv1.2 TLSv1.3`
    - Keep existing `/api` and `/email/verify` locations with `try_files` to FastCGI
    - Add `fastcgi_param X_FORWARDED_PROTO https` to the PHP-FPM location block
    - Keep existing `/` proxy to `http://frontend:5173` with WebSocket upgrade headers
    - Add `proxy_set_header X-Forwarded-Proto https` to the frontend proxy location
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 5.2, 6.1, 6.2_

- [x] 3. Update Docker Compose and root environment
  - [x] 3.1 Update `docker-compose.yml` nginx service
    - Add port mapping `"${APP_SSL_PORT:-443}:443"` alongside existing port 80 mapping
    - Add volume mount `./docker/nginx/certs:/etc/nginx/certs:ro`
    - _Requirements: 3.1, 3.2, 3.3_

  - [x] 3.2 Update `.env.example` with new `APP_SSL_PORT` variable
    - Add `APP_SSL_PORT=443` to the Application section
    - _Requirements: 3.4, 7.3_

- [x] 4. Configure Laravel backend for HTTPS
  - [x] 4.1 Update `backend/.env.example` with HTTPS-related variables
    - Change `APP_URL` from `http://localhost` to `https://localhost`
    - Add `SESSION_SECURE_COOKIE=true`
    - Add `SANCTUM_STATEFUL_DOMAINS=localhost,localhost:443`
    - _Requirements: 4.1, 4.3, 4.4, 7.3_

  - [x] 4.2 Configure TrustProxies middleware in `backend/bootstrap/app.php`
    - Add `$middleware->trustProxies(at: '*')` to trust all proxies so `X-Forwarded-Proto: https` from Nginx is respected
    - This ensures Laravel detects HTTPS correctly for URL generation, secure cookies, and Sanctum
    - _Requirements: 4.2, 4.5_

- [x] 5. Checkpoint - Verify configuration
  - Ensure all configuration files are consistent and correctly reference each other. Ask the user to run `docker/nginx/certs/generate-cert.sh` to generate certificates, then `docker compose up -d` to verify HTTPS is working. Ask the user if questions arise.

- [x] 6. Update project README with HTTPS setup instructions
  - [x] 6.1 Add HTTPS setup section to `README.md`
    - Document how to generate the self-signed certificate using the script
    - Document how to trust the certificate on macOS (`security add-trusted-cert`), Linux (`update-ca-certificates`), and Windows (`certutil`)
    - Note the `APP_SSL_PORT` environment variable
    - Mention that HTTP requests on port 80 auto-redirect to HTTPS
    - _Requirements: 7.1, 7.2, 7.3_

- [x] 7. Final checkpoint - Full HTTPS verification
  - Ensure all files are created and consistent. Ask the user to verify: HTTPS loads at `https://localhost`, HTTP redirects to HTTPS, session cookies have Secure flag, Sanctum auth works over HTTPS, and Vite HMR works through the proxy. Ask the user if questions arise.

## Notes

- No automated tests per project policy — correctness properties serve as manual verification guides
- All commands should be run inside Docker containers via `docker compose exec` where applicable
- Certificate files are gitignored; each developer generates their own via the helper script
