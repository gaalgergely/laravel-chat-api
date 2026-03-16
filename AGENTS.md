# Laravel Chat API - Agent Context

## Stack

- **Backend**: Laravel 12, PHP 8.2, Laravel Sanctum, MySQL 8
- **Frontend**: Vue 3, TypeScript, Vite, Pinia, Vue Router, Tailwind CSS
- **Infra**: Docker Compose (nginx, backend, frontend, db, phpMyAdmin, mailpit)

## Project Structure

```
backend/     # Laravel API (app, routes, database, tests)
frontend/    # Vue SPA (src/components, src/views, src/stores)
docker/      # nginx config
```

## Conventions

- **Do not write tests** unless explicitly requested by the user.

### Backend (Laravel)
- Use `declare(strict_types=1)` in all PHP files
- Form Requests for validation; API Resources for JSON responses
- `auth:sanctum` + `verified` middleware for protected routes
- Run `./vendor/bin/pint` for PHP formatting

### Frontend (Vue)
- Composition API with `<script setup>`
- Pinia stores; `@/` alias for imports
- Use `api` from `@/lib/axios` for HTTP (handles Bearer token)

### API
- JSON only; Bearer token auth via Sanctum
- Base URL: `/api` (proxied via nginx)

## Commands

- `composer dev` (backend): serve + queue + logs + vite
- `composer test` (backend): PHPUnit
- `npm run dev` (frontend): Vite dev server
- `npm run build` (frontend): vue-tsc + vite build
- `npm run lint` (frontend): ESLint with auto-fix
- `npm run test` (frontend): Vitest (watch); `npm run test:run` for single run
