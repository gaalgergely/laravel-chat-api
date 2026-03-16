# CLI Command Conventions

## Docker-First Execution
- All npm commands MUST be run inside Docker containers via `docker compose exec`
- Frontend npm commands: `docker compose exec frontend npm <command>`
- Backend composer/artisan commands: `docker compose exec backend <command>`
- NEVER run npm, composer, or artisan commands directly on the host machine
