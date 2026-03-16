# Requirements Document

## Introduction

This document defines the requirements for a full-stack Chat Application built with Laravel (v11+) on the backend and Vue.js (v3+) on the frontend. The project uses a separated folder structure with a `backend/` folder for the Laravel application and a `frontend/` folder for the Vue.js SPA. The entire development environment is orchestrated via Docker Compose, providing containerized services for the backend, frontend, database, and web server. The backend provides a REST API that enables users to register with email verification, manage mutual friendships, discover other active users, and exchange text messages with friends. The Vue.js frontend provides a single-page application (SPA) that consumes the Chat_API and delivers an interactive user experience for all features. The system targets PHP 8.3+ with MySQL/MariaDB, uses Vite for frontend asset bundling, and follows a modular, testable architecture.

## Glossary

- **Chat_API**: The Laravel-based REST API application that serves all endpoints described in this document.
- **Chat_Frontend**: The Vue.js 3 single-page application that provides the user interface and consumes the Chat_API.
- **User**: A registered account in the system, identified by a unique email address.
- **Active_User**: A User whose email address has been verified through the email confirmation process.
- **Inactive_User**: A User whose email address has not yet been verified.
- **Friend_Request**: A request sent from one Active_User to another Active_User to establish a mutual friendship.
- **Friendship**: A confirmed, mutual (two-way) relationship between two Active_Users that enables messaging.
- **Message**: A text-based communication sent from one Active_User to another Active_User with whom a Friendship exists.
- **Pagination**: A mechanism that divides large result sets into discrete pages with configurable page size.
- **Email_Verification**: The process of confirming a User's email address by sending a verification link and requiring the User to activate it.
- **Vue_Router**: The official Vue.js routing library used by the Chat_Frontend to manage client-side navigation between views.
- **Pinia**: The official Vue.js state management library used by the Chat_Frontend to manage application state.
- **SPA**: Single-Page Application; a web application that loads a single HTML page and dynamically updates content without full page reloads.
- **Docker_Compose**: A tool for defining and running multi-container Docker applications using a YAML configuration file (`docker-compose.yml`).
- **Docker_Container**: An isolated runtime environment created from a Docker image that runs a single service (e.g., PHP-FPM, Node.js, Nginx, or MySQL).
- **Nginx_Container**: The Docker_Container running Nginx that acts as a reverse proxy and web server, routing HTTP requests to the appropriate backend or frontend service.
- **Backend_Container**: The Docker_Container running PHP-FPM that executes the Laravel Chat_API application from the `backend/` folder.
- **Frontend_Container**: The Docker_Container running Node.js with the Vite development server that serves the Vue.js Chat_Frontend from the `frontend/` folder.
- **Database_Container**: The Docker_Container running MySQL or MariaDB that provides the persistent data store for the Chat_API.
- **PhpMyAdmin_Container**: The Docker_Container running phpMyAdmin that provides a web-based interface for managing the MySQL/MariaDB database.
- **Mailpit_Container**: The Docker_Container running Mailpit that captures all outgoing emails from the Chat_API and provides a web-based UI for viewing them during development.

## Requirements

### Requirement 1: User Registration

**User Story:** As a new user, I want to register with my email address, so that I can create an account and access the Chat_API.

#### Acceptance Criteria

1. WHEN a registration request is received with a valid email and password, THE Chat_API SHALL create a new User record and return the User details with a 201 status code.
2. WHEN a registration request is received with an email that already exists in the system, THE Chat_API SHALL reject the request and return a 422 status code with a descriptive error message.
3. WHEN a registration request is received with an invalid email format, THE Chat_API SHALL reject the request and return a 422 status code with a validation error message.
4. WHEN a registration request is received without a password or with a password shorter than 8 characters, THE Chat_API SHALL reject the request and return a 422 status code with a validation error message.
5. THE Chat_API SHALL require a name field during registration and reject requests missing the name with a 422 status code.

### Requirement 2: Email Verification

**User Story:** As a registered user, I want to verify my email address, so that I can become an Active_User and access all Chat_API features.

#### Acceptance Criteria

1. WHEN a new User is registered, THE Chat_API SHALL send an Email_Verification link to the registered email address.
2. WHEN a User clicks a valid Email_Verification link, THE Chat_API SHALL mark the User as an Active_User and return a success response.
3. WHEN a User clicks an expired or invalid Email_Verification link, THE Chat_API SHALL reject the verification and return a 403 status code with a descriptive error message.
4. WHEN an Active_User requests a new verification email, THE Chat_API SHALL send a fresh Email_Verification link to the User's email address.
5. WHILE a User is an Inactive_User, THE Chat_API SHALL restrict access to friend management, user listing, and messaging endpoints and return a 403 status code.

### Requirement 3: User Authentication

**User Story:** As a registered user, I want to log in to the Chat_API, so that I can access protected endpoints.

#### Acceptance Criteria

1. WHEN a login request is received with valid credentials, THE Chat_API SHALL return an API authentication token and the User details.
2. WHEN a login request is received with invalid credentials, THE Chat_API SHALL reject the request and return a 401 status code with a descriptive error message.
3. WHEN an authenticated User sends a logout request, THE Chat_API SHALL revoke the current authentication token and return a success response.
4. THE Chat_API SHALL use Laravel Sanctum for token-based API authentication.
5. WHEN an unauthenticated request is made to a protected endpoint, THE Chat_API SHALL return a 401 status code.

### Requirement 4: User Listing

**User Story:** As an Active_User, I want to browse a list of other active users, so that I can find people to send Friend_Requests to.

#### Acceptance Criteria

1. WHEN an Active_User requests the user list, THE Chat_API SHALL return a paginated list of Active_Users excluding the requesting User.
2. WHEN an Active_User requests the user list with a name filter parameter, THE Chat_API SHALL return only Active_Users whose name matches the filter (partial, case-insensitive match).
3. THE Chat_API SHALL return Pagination metadata including current page, total pages, per-page count, and total record count in the user list response.
4. WHEN an Active_User requests the user list with a specific page number and per-page count, THE Chat_API SHALL return the corresponding page of results.
5. IF the requested page number exceeds the total number of pages, THEN THE Chat_API SHALL return an empty data set with valid Pagination metadata.

### Requirement 5: Send Friend Request

**User Story:** As an Active_User, I want to send a Friend_Request to another Active_User, so that I can establish a Friendship and start messaging.

#### Acceptance Criteria

1. WHEN an Active_User sends a Friend_Request to another Active_User, THE Chat_API SHALL create a pending Friend_Request record and return a 201 status code.
2. WHEN an Active_User sends a Friend_Request to an Inactive_User, THE Chat_API SHALL reject the request and return a 422 status code with a descriptive error message.
3. WHEN an Active_User sends a Friend_Request to a User with whom a pending Friend_Request or Friendship already exists, THE Chat_API SHALL reject the request and return a 409 status code with a descriptive error message.
4. WHEN an Active_User sends a Friend_Request to themselves, THE Chat_API SHALL reject the request and return a 422 status code with a descriptive error message.
5. IF the target User does not exist, THEN THE Chat_API SHALL return a 404 status code.

### Requirement 6: Respond to Friend Request

**User Story:** As an Active_User, I want to accept or decline a Friend_Request, so that I can manage who I communicate with.

#### Acceptance Criteria

1. WHEN an Active_User accepts a pending Friend_Request, THE Chat_API SHALL create a mutual Friendship between both Users and return a success response.
2. WHEN an Active_User declines a pending Friend_Request, THE Chat_API SHALL remove the Friend_Request record and return a success response.
3. WHEN an Active_User attempts to respond to a Friend_Request not addressed to them, THE Chat_API SHALL return a 403 status code.
4. IF the Friend_Request does not exist or is no longer pending, THEN THE Chat_API SHALL return a 404 status code with a descriptive error message.

### Requirement 7: List Friends and Friend Requests

**User Story:** As an Active_User, I want to view my friends and pending Friend_Requests, so that I can manage my social connections.

#### Acceptance Criteria

1. WHEN an Active_User requests their friend list, THE Chat_API SHALL return a paginated list of all Users with whom the requesting User has a confirmed Friendship.
2. WHEN an Active_User requests their pending Friend_Requests, THE Chat_API SHALL return a list of received pending Friend_Requests with sender details.
3. THE Chat_API SHALL return Pagination metadata in the friend list response.

### Requirement 8: Remove Friendship

**User Story:** As an Active_User, I want to remove a friend, so that I can manage my connections and stop messaging with that User.

#### Acceptance Criteria

1. WHEN an Active_User removes a Friendship, THE Chat_API SHALL delete the mutual Friendship record for both Users and return a success response.
2. IF the specified Friendship does not exist, THEN THE Chat_API SHALL return a 404 status code.
3. WHEN a Friendship is removed, THE Chat_API SHALL retain existing Message records between the two Users.

### Requirement 9: Send Message

**User Story:** As an Active_User, I want to send a text Message to a friend, so that I can communicate with them.

#### Acceptance Criteria

1. WHEN an Active_User sends a Message to a User with whom a Friendship exists, THE Chat_API SHALL store the Message and return the Message details with a 201 status code.
2. WHEN an Active_User sends a Message to a User with whom no Friendship exists, THE Chat_API SHALL reject the request and return a 403 status code with a descriptive error message.
3. WHEN an Active_User sends a Message with an empty or missing body, THE Chat_API SHALL reject the request and return a 422 status code with a validation error message.
4. THE Chat_API SHALL store the sender, recipient, message body, and timestamp for each Message.

### Requirement 10: Retrieve Messages

**User Story:** As an Active_User, I want to retrieve my message history with a friend, so that I can read our conversation.

#### Acceptance Criteria

1. WHEN an Active_User requests messages with a specific friend, THE Chat_API SHALL return a paginated list of Messages between the two Users ordered by timestamp (newest first).
2. THE Chat_API SHALL return Pagination metadata in the message list response.
3. WHEN an Active_User requests messages with a User with whom no Friendship exists, THE Chat_API SHALL return a 403 status code.
4. THE Chat_API SHALL include sender identifier, recipient identifier, message body, and timestamp in each Message response.

### Requirement 11: API Response Format

**User Story:** As an API consumer, I want consistent response formats, so that I can reliably parse API responses.

#### Acceptance Criteria

1. THE Chat_API SHALL return all responses in JSON format.
2. THE Chat_API SHALL include appropriate HTTP status codes for success (200, 201), client errors (401, 403, 404, 409, 422), and server errors (500).
3. THE Chat_API SHALL return validation errors as a JSON object with a field-level error structure.
4. THE Chat_API SHALL use Laravel API Resource classes to format response payloads.

### Requirement 12: Database and Architecture

**User Story:** As a developer, I want a well-structured database and codebase, so that the application is maintainable and testable.

#### Acceptance Criteria

1. THE Chat_API SHALL use Laravel database migrations to define all database tables.
2. THE Chat_API SHALL use Eloquent models with defined relationships for User, Friendship, Friend_Request, and Message entities.
3. THE Chat_API SHALL use Form Request classes for input validation on all endpoints that accept user input.
4. THE Chat_API SHALL use MySQL or MariaDB as the database engine.

### Requirement 13: Project Documentation

**User Story:** As a developer, I want a README file, so that I can understand how to install and use the Chat_API.

#### Acceptance Criteria

1. THE Chat_API SHALL include a README.md file at the project root.
2. THE README.md SHALL contain installation instructions including environment setup, dependency installation, and database migration steps.
3. THE README.md SHALL contain API usage instructions with endpoint descriptions and example requests.
4. THE README.md SHALL list all system prerequisites (PHP version, Laravel version, database engine, Node.js version, Docker, and Docker Compose).
5. THE README.md SHALL contain Docker Compose setup instructions including how to build and start all containers, run database migrations inside the Backend_Container, and access the application.
6. THE README.md SHALL document the URLs and ports for all development tools including phpMyAdmin and Mailpit.

### Requirement 15: Vue.js Frontend Integration

**User Story:** As a developer, I want the Vue.js frontend as a separate project in the `frontend/` folder, so that the frontend and backend can be developed, built, and deployed independently.

#### Acceptance Criteria

1. THE Chat_Frontend SHALL be a Vue.js 3 SPA located in the `frontend/` folder, using Vite as the build tool.
2. THE Chat_Frontend SHALL use Vue_Router for client-side routing between views.
3. THE Chat_Frontend SHALL use Pinia for centralized state management of authentication state, user data, friend lists, and messages.
4. THE Chat_Frontend SHALL communicate with the Chat_API using Axios configured with the base API URL and authentication token headers.
5. THE Nginx_Container SHALL serve the Chat_Frontend SPA entry point and proxy API requests to the Backend_Container.
6. THE Chat_Frontend SHALL use Tailwind CSS as the utility-first CSS framework for all styling and UI/UX design.
7. THE Chat_Frontend SHALL configure Tailwind CSS with Vite via PostCSS and include it in the main CSS entry point.

### Requirement 16: Registration View

**User Story:** As a new user, I want a registration page, so that I can create an account through the browser.

#### Acceptance Criteria

1. THE Chat_Frontend SHALL display a registration form with fields for name, email, password, and password confirmation.
2. WHEN a User submits the registration form with valid data, THE Chat_Frontend SHALL send a registration request to the Chat_API and display a success message instructing the User to verify their email.
3. WHEN the Chat_API returns validation errors for the registration request, THE Chat_Frontend SHALL display the field-level error messages next to the corresponding form fields.
4. WHILE the registration request is in progress, THE Chat_Frontend SHALL disable the submit button and display a loading indicator.

### Requirement 17: Login View

**User Story:** As a registered user, I want a login page, so that I can authenticate and access the application.

#### Acceptance Criteria

1. THE Chat_Frontend SHALL display a login form with fields for email and password.
2. WHEN a User submits the login form with valid credentials, THE Chat_Frontend SHALL store the authentication token in Pinia state and redirect the User to the main application view.
3. WHEN the Chat_API returns a 401 status for the login request, THE Chat_Frontend SHALL display an error message indicating invalid credentials.
4. THE Chat_Frontend SHALL provide a navigation link from the login view to the registration view and vice versa.
5. WHILE the login request is in progress, THE Chat_Frontend SHALL disable the submit button and display a loading indicator.

### Requirement 18: Email Verification Notice View

**User Story:** As an Inactive_User, I want to see a verification notice, so that I know I need to verify my email before using the application.

#### Acceptance Criteria

1. WHILE a User is an Inactive_User, THE Chat_Frontend SHALL display a verification notice page informing the User to check their email for the verification link.
2. THE Chat_Frontend SHALL provide a button to request a new Email_Verification link from the Chat_API.
3. WHEN the resend verification request succeeds, THE Chat_Frontend SHALL display a confirmation message that a new verification email has been sent.

### Requirement 19: User Listing View

**User Story:** As an Active_User, I want to browse other active users in the application, so that I can find people to connect with.

#### Acceptance Criteria

1. THE Chat_Frontend SHALL display a paginated list of Active_Users retrieved from the Chat_API, excluding the currently authenticated User.
2. THE Chat_Frontend SHALL provide a text input for filtering users by name, sending the filter parameter to the Chat_API.
3. WHEN the User types in the name filter input, THE Chat_Frontend SHALL debounce the input by 300 milliseconds before sending the filtered request to the Chat_API.
4. THE Chat_Frontend SHALL display pagination controls that allow the User to navigate between pages of results.
5. THE Chat_Frontend SHALL display a "Send Friend Request" button next to each User in the list who is not already a friend or pending Friend_Request recipient.

### Requirement 20: Friend Management View

**User Story:** As an Active_User, I want to manage my friends and friend requests, so that I can control my social connections.

#### Acceptance Criteria

1. THE Chat_Frontend SHALL display a list of the authenticated User's confirmed friends retrieved from the Chat_API.
2. THE Chat_Frontend SHALL display a list of pending received Friend_Requests with sender details and accept/decline buttons.
3. WHEN an Active_User clicks the accept button on a Friend_Request, THE Chat_Frontend SHALL send an accept request to the Chat_API and move the User to the friends list upon success.
4. WHEN an Active_User clicks the decline button on a Friend_Request, THE Chat_Frontend SHALL send a decline request to the Chat_API and remove the Friend_Request from the list upon success.
5. THE Chat_Frontend SHALL provide a remove button next to each friend that sends a remove Friendship request to the Chat_API and removes the friend from the list upon success.
6. WHEN a Chat_API request for friend management fails, THE Chat_Frontend SHALL display an error notification with the error message from the response.

### Requirement 21: Messaging View

**User Story:** As an Active_User, I want to send and read messages with my friends, so that I can communicate through the application.

#### Acceptance Criteria

1. WHEN an Active_User selects a friend, THE Chat_Frontend SHALL display the paginated message history between the two Users, ordered by timestamp with the newest messages visible first.
2. THE Chat_Frontend SHALL display a text input and send button for composing new Messages to the selected friend.
3. WHEN an Active_User submits a new Message, THE Chat_Frontend SHALL send the Message to the Chat_API and append the returned Message to the conversation view upon success.
4. WHEN the Chat_API returns a validation error for a Message request, THE Chat_Frontend SHALL display the error message near the message input.
5. THE Chat_Frontend SHALL display pagination controls or a "Load More" button to retrieve older Messages from the Chat_API.
6. THE Chat_Frontend SHALL display the sender name, message body, and formatted timestamp for each Message in the conversation.

### Requirement 22: Frontend Route Guards

**User Story:** As a user, I want the application to protect routes based on my authentication and verification status, so that I can only access pages I am authorized to view.

#### Acceptance Criteria

1. WHEN an unauthenticated User navigates to a protected route, THE Chat_Frontend SHALL redirect the User to the login view.
2. WHEN an authenticated User navigates to the login or registration route, THE Chat_Frontend SHALL redirect the User to the main application view.
3. WHILE a User is an Inactive_User, THE Chat_Frontend SHALL redirect navigation to protected application routes to the email verification notice view.
4. WHEN the Chat_API returns a 401 status on any request, THE Chat_Frontend SHALL clear the stored authentication token and redirect the User to the login view.

### Requirement 23: Frontend Layout and Navigation

**User Story:** As a user, I want a consistent layout with navigation, so that I can move between sections of the application.

#### Acceptance Criteria

1. THE Chat_Frontend SHALL display a navigation bar for authenticated Users with links to the user listing, friend management, and messaging views.
2. THE Chat_Frontend SHALL display the authenticated User's name in the navigation bar.
3. THE Chat_Frontend SHALL provide a logout button in the navigation bar that sends a logout request to the Chat_API, clears the authentication state, and redirects to the login view.
4. THE Chat_Frontend SHALL display a responsive layout that adapts to screen widths of 320 pixels and above.

### Requirement 24: Frontend Error Handling

**User Story:** As a user, I want clear feedback when something goes wrong, so that I understand what happened and what to do next.

#### Acceptance Criteria

1. WHEN the Chat_API returns a 500 status code, THE Chat_Frontend SHALL display a generic error notification informing the User that something went wrong.
2. WHEN a network request fails due to a connection error, THE Chat_Frontend SHALL display a notification informing the User to check their internet connection.
3. IF the Chat_Frontend encounters an unhandled error in a component, THEN THE Chat_Frontend SHALL display a fallback error message instead of a blank screen.


### Requirement 25: Docker Compose Development Environment

**User Story:** As a developer, I want a Docker Compose configuration for the full development stack, so that I can run the entire application locally with a single command and have a consistent development environment.

#### Acceptance Criteria

1. THE project SHALL include a `docker-compose.yml` file at the project root that defines all services required to run the application.
2. THE Docker_Compose configuration SHALL define a Backend_Container running PHP-FPM to execute the Laravel Chat_API.
3. THE Docker_Compose configuration SHALL define a Frontend_Container running Node.js with the Vite development server to serve the Chat_Frontend.
4. THE Docker_Compose configuration SHALL define a Database_Container running MySQL or MariaDB for persistent data storage.
5. THE Docker_Compose configuration SHALL define an Nginx_Container that acts as a reverse proxy, routing API requests to the Backend_Container and frontend requests to the Frontend_Container.
6. THE Docker_Compose configuration SHALL mount the `backend/` folder as a volume in the Backend_Container so that code changes are reflected without rebuilding the container.
7. THE Docker_Compose configuration SHALL mount the `frontend/` folder as a volume in the Frontend_Container so that code changes trigger Vite hot module replacement.
8. THE Docker_Compose configuration SHALL use environment variables from a `.env` file at the project root to configure service settings including database credentials, application ports, and API URLs.
9. THE project SHALL include a Dockerfile in the `backend/` folder that defines the PHP-FPM image with required PHP extensions for Laravel.
10. THE project SHALL include a Dockerfile in the `frontend/` folder that defines the Node.js image for running the Vite development server.
11. IF a Docker_Container fails to start, THEN Docker_Compose SHALL log a descriptive error message to the container output.
12. THE Docker_Compose configuration SHALL define a named volume for the Database_Container data directory so that database contents persist across container restarts.
13. THE Docker_Compose configuration SHALL define a PhpMyAdmin_Container that provides a web-based database management interface accessible on a configurable host port, connected to the Database_Container.
14. THE Docker_Compose configuration SHALL define a Mailpit_Container that captures all outgoing SMTP emails from the Backend_Container and provides a web-based UI for viewing captured emails on a configurable host port.
15. THE Backend_Container SHALL be configured to use the Mailpit_Container as its SMTP server (via Laravel MAIL_MAILER, MAIL_HOST, and MAIL_PORT environment variables) so that all emails including Email_Verification links are captured by Mailpit during development.

### Requirement 26: Project Folder Structure

**User Story:** As a developer, I want the frontend and backend separated into distinct folders, so that each application has its own dependency management, configuration, and build process.

#### Acceptance Criteria

1. THE project SHALL contain a `backend/` folder at the project root that holds the complete Laravel application including all Chat_API source code, configuration, migrations, and tests.
2. THE project SHALL contain a `frontend/` folder at the project root that holds the complete Vue.js 3 Chat_Frontend application including all components, views, router, store, and Vite configuration.
3. THE project SHALL contain the `docker-compose.yml` file at the project root, alongside the `backend/` and `frontend/` folders.
4. THE `backend/` folder SHALL contain its own `.env` file for Laravel-specific environment configuration.
5. THE `frontend/` folder SHALL contain its own `package.json` and Vite configuration for frontend dependency management and build tooling.

### Requirement 27: Database Seed Data

**User Story:** As a developer, I want pre-populated seed data, so that I can immediately test and demo the application without manually creating records.

#### Acceptance Criteria

1. THE Chat_API SHALL include Laravel model factories for User, FriendRequest, Friendship, and Message models that generate realistic fake data using Faker.
2. THE Chat_API SHALL include a database seeder that creates a set of sample Active_Users with verified email addresses and known credentials (e.g., `test@example.com` / `password`) documented in the README.md.
3. THE database seeder SHALL create sample Inactive_Users to test email verification flows.
4. THE database seeder SHALL create sample Friendships between some of the seeded Active_Users.
5. THE database seeder SHALL create sample pending Friend_Requests between some of the seeded Active_Users.
6. THE database seeder SHALL create sample Messages between seeded Active_Users who have Friendships.
7. THE database seeder SHALL be executable via `php artisan db:seed` and re-runnable with `php artisan migrate:fresh --seed` without errors.
8. THE README.md SHALL document the seeded test user credentials and how to run the seeder.
