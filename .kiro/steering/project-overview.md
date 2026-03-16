# Chat API Project Overview

## Tech Stack
- Backend: Laravel 11+ (PHP 8.3+) with Sanctum authentication
- Frontend: Vue 3 (Composition API, TypeScript) with Pinia, Vue Router, Axios, Tailwind CSS
- Database: MySQL 8.0 / MariaDB
- Dev Environment: Docker Compose (PHP-FPM, Node.js, Nginx, MySQL)
- Build Tool: Vite

## Project Structure
```
/
├── backend/          # Laravel application
├── frontend/         # Vue.js SPA
├── docker/           # Docker config files (nginx, etc.)
├── docker-compose.yml
├── .env.example
└── README.md
```

## API Design
- RESTful JSON API under `/api/` prefix
- Token-based auth via Laravel Sanctum
- Paginated list endpoints with metadata
- Consistent error response format with field-level validation errors

## Key Domain Concepts
- Users register with email, must verify email to become active
- Active users can send/accept/decline friend requests
- Friendships are mutual (two-way)
- Only friends can exchange messages
