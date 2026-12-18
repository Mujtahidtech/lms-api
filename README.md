# Mujtahid LMS API v2

Clean modular Laravel 13 API (`app/Domain/<Module>/`) for the Mujtahid LMS platform.

## Architecture

- `app/Support/` — unified `ApiResponse` envelope (`{ success, data, meta }` / `{ success, error: { code, message, errors } }`), `SlugGenerator`, `PasswordGenerator`.
- `app/Domain/Access/` — Spatie Permission roles (`supervisor`, `center`, `teacher`, `student`, `guardian`) and `RoleProvisionerContract` implementation.
- `app/Domain/Identity/` — supervisor bootstrap (`Mujtahid Admin Register`), unified login (`email` / `mobile` / `slug`), logout, and active account enforcement.
- `app/Domain/Tenancy/` — center & independent teacher registration (pending supervisor approval), center teacher creation, supervisor approvals/rejections, and directory endpoints (`/users`, `/centers/{center}/teachers`, `/centers/{center}/students`, `/teachers/{teacher}/students`, `/teachers/independent`).
- `app/Domain/Academics/` — dashboard student creation (auto-generated unique `slug` + `password`) and guardian creation (`student_id` + `name` -> auto-generated `slug` + `password`).

## Local Setup

```powershell
composer install
cp .env.example .env
php artisan key:generate
# Set MUJTAHID_ADMIN_SECRET in .env
php artisan migrate --seed
```

## Quality Gates

```powershell
php vendor/bin/pint --test
php vendor/bin/phpstan analyse
php artisan test
```

## Postman

Import `postman/Mujtahid-LMS-v2.postman_collection.json` and `postman/Mujtahid-LMS-v2.postman_environment.json`.
