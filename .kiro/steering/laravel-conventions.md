---
inclusion: fileMatch
fileMatchPattern: "backend/**"
---

# Laravel Backend Conventions

## General
- Use PHP 8.3+ features: typed properties, enums, match expressions, readonly properties, named arguments
- Follow PSR-12 coding style
- Use strict types: `declare(strict_types=1);` in every PHP file

## Architecture
- Controllers should be thin — delegate business logic to service classes or actions
- Use Form Request classes for all input validation
- Use API Resource classes for all JSON responses
- Use Eloquent relationships and scopes instead of raw queries
- Use database transactions for operations that modify multiple tables

## Naming
- Models: singular PascalCase (e.g., `User`, `FriendRequest`, `Message`)
- Controllers: PascalCase with `Controller` suffix (e.g., `FriendRequestController`)
- Form Requests: PascalCase with `Request` suffix (e.g., `StoreFriendRequestRequest`)
- API Resources: PascalCase with `Resource` suffix (e.g., `UserResource`)
- Migrations: snake_case with descriptive names (e.g., `create_friend_requests_table`)
- Routes: kebab-case plural nouns for RESTful resources (e.g., `/api/friend-requests`)

## Authentication
- Use Laravel Sanctum for API token authentication
- Apply `auth:sanctum` middleware to protected routes
- Apply `verified` middleware to routes requiring email verification

## Testing
- Use PHPUnit / Pest for feature tests
- Use `RefreshDatabase` trait in all test classes
- Use factories and seeders for test data
- Test both happy paths and error cases
- Assert HTTP status codes and JSON structure in API tests

## Error Handling
- Return consistent JSON error responses with `message` field
- Use appropriate HTTP status codes (401, 403, 404, 409, 422, 500)
- Never expose stack traces or internal details in API responses
