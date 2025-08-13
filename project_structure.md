# Project Structure and Development Overview

This document provides an overview of the structure and development approach for the Study Abroad Project, built with Laravel 10, Sanctum, and Spatie Laravel Permission.

---

## 1. Directory Structure

```
Root/
├── app/                # Main application code (MVC)
│   ├── Console/        # Artisan commands
│   ├── Exceptions/     # Custom exception handlers
│   ├── Helpers/        # Helper classes (e.g., ResponseHelper)
│   ├── Http/           # Controllers, Middleware, Requests
│   │   ├── Controllers/
│   │   │   └── API/    # API-specific controllers
│   │   ├── Middleware/ # HTTP middleware
│   │   └── Requests/   # Form request validation
│   ├── Models/         # Eloquent models (User, Student, FollowUp)
│   ├── Providers/      # Service providers
│   └── Services/       # Business logic services (e.g., UserService)
├── bootstrap/          # Laravel bootstrap files
├── config/             # Application configuration (auth, permission, etc.)
├── database/           # Migrations, seeders, factories
│   ├── migrations/     # DB schema
│   ├── seeders/        # Initial data (roles, permissions)
│   └── factories/      # Model factories for testing
├── public/             # Web server root (index.php, assets)
├── resources/          # Views (Blade), JS, CSS
├── routes/             # Route definitions (api.php, web.php)
├── storage/            # Logs, cache, sessions, user files
├── tests/              # Unit and feature tests
├── vendor/             # Composer dependencies
├── artisan             # Artisan CLI entry point
├── composer.json       # Composer dependencies and autoload
├── package.json        # Node dependencies (if any)
├── vite.config.js      # Vite build config
└── README.md           # Project and framework info
```

---

## 2. Main Components

### Controllers
- Located in `app/Http/Controllers/` (API controllers in `API/` subfolder).
- Example: `UserAuthController` handles registration, login, and logout.

### Models
- Located in `app/Models/`.
- Main models: `User`, `Student`, `FollowUp`.
- `User` uses Spatie's `HasRoles` trait for role/permission management.

### Services
- Located in `app/Services/`.
- Encapsulate business logic (e.g., `UserService` for user registration/login).

### Requests
- Located in `app/Http/Requests/`.
- Handle validation for incoming API requests (e.g., `RegisterRequest`, `LoginRequest`).

### Middleware
- Located in `app/Http/Middleware/`.
- Includes Laravel and Spatie Permission middleware for auth, roles, and permissions.
- Registered in `app/Http/Kernel.php`.

### Helpers
- Located in `app/Helpers/`.
- Example: `ResponseHelper` for standardized API responses.

### Database
- Migrations: `database/migrations/` (users, students, follow_ups, permissions, etc.)
- Seeders: `database/seeders/` (e.g., `RolesAndPermissionsSeeder` for initial roles/permissions)
- Factories: `database/factories/` (e.g., `UserFactory` for test data)

### Routes
- Defined in `routes/api.php` (API) and `routes/web.php` (web).
- API routes use Sanctum for authentication and Spatie middleware for role/permission checks.

### Config
- `config/permission.php`: Spatie Permission config (table names, cache, teams, etc.)
- `config/auth.php`: Auth guards and providers.

### Public & Resources
- `public/`: Entry point (`index.php`), static assets.
- `resources/views/`: Blade templates.
- `resources/js/`, `resources/css/`: Frontend assets.

### Tests
- `tests/Feature/`: Feature (integration) tests.
- `tests/Unit/`: Unit tests.

---

## 3. Development Approach

- **Framework**: Laravel 10, using modern PHP (8.1+), Eloquent ORM, and service-based architecture.
- **Authentication**: Laravel Sanctum for API token authentication.
- **Authorization**: Spatie Laravel Permission for roles and permissions, enforced via middleware.
- **Validation**: Form Request classes for input validation.
- **API Structure**: RESTful, with standardized JSON responses via helpers.
- **Testing**: PHPUnit for unit and feature tests, with model factories for test data.
- **Seeding**: Initial roles and permissions seeded via `RolesAndPermissionsSeeder`.
- **Configuration**: All major features (auth, permissions, cache, etc.) are configurable via the `config/` directory.

---

## 4. How to Extend

- Add new models to `app/Models/` and migrations to `database/migrations/`.
- Add new API endpoints in `routes/api.php` and corresponding controllers/services.
- Add new roles/permissions in the seeder and update `config/permission.php` as needed.
- Add new middleware or helpers as required for business logic or response formatting.

---

## 5. Conventions

- Follows PSR-4 autoloading (see `composer.json`).
- Uses service classes for business logic, keeping controllers thin.
- Uses Form Requests for validation.
- Uses Spatie's traits for role/permission management.
- API responses are standardized via helpers.

---

This structure ensures a scalable, maintainable, and testable Laravel application, following best practices for modern PHP and Laravel development. 