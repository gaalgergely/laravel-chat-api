---
inclusion: fileMatch
fileMatchPattern: "{docker-compose.yml,Dockerfile,backend/Dockerfile,frontend/Dockerfile,.env,.env.example}"
---

# Docker Development Environment Conventions

## Structure
- `docker-compose.yml` at project root
- `backend/Dockerfile` for PHP-FPM container
- `frontend/Dockerfile` for Node.js/Vite container
- Nginx config in `docker/nginx/` directory

## Services
- `app` — PHP 8.3 FPM container running Laravel (backend/)
- `frontend` — Node.js container running Vite dev server (frontend/)
- `db` — MySQL 8.0 or MariaDB container with named volume for persistence
- `nginx` — Nginx container as reverse proxy
- `phpmyadmin` — phpMyAdmin for web-based database management
- `mailpit` — Mailpit for capturing and viewing emails during development

## Networking
- Nginx proxies `/api/*` requests to the PHP-FPM backend
- Nginx proxies all other requests to the Vite frontend dev server
- All services on a shared Docker network

## Volumes
- Mount `backend/` into the app container for live reload
- Mount `frontend/` into the frontend container for HMR
- Use named volume for MySQL data persistence

## Environment
- Use `.env` at project root for Docker Compose variables
- Use `backend/.env` for Laravel-specific config
- Never commit secrets — use `.env.example` files as templates
