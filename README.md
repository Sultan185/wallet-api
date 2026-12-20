# Wallet API (Laravel  + HMVC)

A modular Wallet API built with Laravel  using **nwidart/laravel-modules**, **Sanctum** for auth, **Pest** for tests, and **pessimistic locking** for balance safety.

## Architecture

- **HMVC / Modular**: All business logic lives in Modules.
- **Actions/Services**: Core operations implemented as Actions.
- **Pessimistic Locking**: `lockForUpdate()` for balance mutation.
- **Money**: Stored as `decimal(19,2)`.

## Modules

- **AccessControl**: Register, Login, Logout (Sanctum).
- **Wallet**: Wallet + Transaction, deposit, transfer with two-phase commit.
- **Catalog**: Service CRUD + purchase endpoint.

## Directory Structure (Modules)

```
Modules/
	AccessControl/
		app/
			Actions/
			Http/
				Controllers/
				Requests/
				Resources/
			Providers/
		database/
			migrations/
	Wallet/
		app/
			Actions/
			Http/
				Controllers/
				Requests/
				Resources/
			Models/
			Providers/
		database/
			factories/
			migrations/
	Catalog/
		app/
			Actions/
			Http/
				Controllers/
				Requests/
				Resources/
			Models/
			Providers/
		database/
			factories/
			migrations/
```

## Setup

1. Install dependencies:
    - `composer install`
2. Create environment:
    - `cp .env.example .env`
    - `php artisan key:generate`
3. Run migrations:
    - `php artisan migrate`

## Running Tests (Pest)

- `./vendor/bin/pest`

## Postman Collection

A ready-to-import Postman collection is included:

- File: `Wallet-API.postman_collection.json`

### How to Use

1. Import the collection into Postman.
2. Set environment variable `base_url` (e.g., `http://localhost:8000/api`).
3. Run **Auth → Register** or **Auth → Login**.
4. The collection auto-saves `token` and `user_id` to your environment.
5. Call any protected endpoints; the `Authorization: Bearer {{token}}` header is already included.

## API Endpoints (v1)

### AccessControl

- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout` (auth:sanctum)

### Wallet (auth:sanctum)

- `GET /api/v1/wallet`
- `POST /api/v1/wallet/deposit`
- `POST /api/v1/wallet/transfer`
- `GET /api/v1/wallet/transactions`

### Catalog

- `GET /api/v1/services`
- `GET /api/v1/services/{service}`
- `POST /api/v1/services` (auth:sanctum)
- `PUT /api/v1/services/{service}` (auth:sanctum)
- `DELETE /api/v1/services/{service}` (auth:sanctum)
- `POST /api/v1/services/purchase` (auth:sanctum)

## Notes

- Module service providers are declared in each module’s `module.json`.
- Module autoloading is configured via composer-merge-plugin in root `composer.json`.

---

Built by [Mohamed Ashraf Sultan](https://sultan185.github.io/pro)
