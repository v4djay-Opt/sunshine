# Meta Ads Billing API

Laravel 12 API foundation for the private Meta Ads Billing Dashboard Android app.

## Requirements

- PHP 8.2 or newer
- Composer 2
- SQLite for quick local development, or MySQL 8 for the target environment

## Quick Start

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

The API is then available at `http://127.0.0.1:8000/api` and the web master
portal at `http://127.0.0.1:8000/login`.

For the fastest local setup, change `DB_CONNECTION` to `sqlite` in `.env` and ensure `database/database.sqlite` exists. The test suite always uses an in-memory SQLite database.

## Demo Users

All seeded users use the local-only password `password`:

| Email | Role |
| --- | --- |
| `admin@example.com` | Admin |
| `billing@example.com` | Billing operator |
| `viewer@example.com` | Viewer |

Seed data is synthetic and contains no Meta access token or client-sensitive information.

## Web Master Portal

The session-authenticated portal is the master place for billing adjustments.
Admins can preview and save fixed CPL, GST, previous balance, additional
charges, discount, and internal notes at:

```text
GET /admin
GET /admin/campaigns/{campaign}/billing
```

The Android client is intentionally read-only. It fetches the same API data as
the portal, so a saved web change is visible after an app refresh or reopen.

## Available Endpoints

| Method | Endpoint | Authentication |
| --- | --- | --- |
| GET | `/api/health` | Public |
| POST | `/api/login` | Public, rate limited |
| GET | `/api/user` | Sanctum bearer token |
| POST | `/api/logout` | Sanctum bearer token |
| GET | `/api/dashboard/summary` | Sanctum bearer token |
| GET | `/api/campaigns` | Sanctum bearer token |
| GET | `/api/campaigns/{campaign}` | Sanctum bearer token |
| POST | `/api/campaigns/{campaign}/calculation-preview` | Admin or billing operator token |
| PUT | `/api/campaigns/{campaign}/billing-settings` | Admin or billing operator token |
| GET | `/api/payments` | Sanctum bearer token |
| POST | `/api/payments` | Admin or billing operator token |
| POST | `/api/payments/{payment}/void` | Admin token |
| POST | `/api/meta/sync` | Admin token |
| GET | `/api/sync-status` | Sanctum bearer token |

All API responses use the envelope defined in `docs/API.md`.

The preview endpoint uses exact decimal arithmetic, applies half-up output rounding, and never saves a calculation snapshot.

Billing settings can only be saved with the reporting period used for their
preview. Payments are immutable transactions; admins void them instead of
deleting them.

Dashboard endpoints support `today` (default), `yesterday`, `last_7_days`, `this_month`, `lifetime`, and `custom` date filters. Custom ranges require `date_from` and `date_to` in `Y-m-d` format. Campaign lists additionally support search, status, project, ad-account, and pagination filters.

Dashboard summary payments are counted once across the selected campaigns. Individual campaign rows retain the documented project-and-campaign payment scope.

## Meta Synchronization

Set the following production secrets and API version in `.env`:

```dotenv
META_GRAPH_API_VERSION=v25.0
META_ACCESS_TOKEN=your-system-user-access-token
```

The API version is configurable so it can be upgraded independently of application code. Never commit a real Meta access token.

Manual sync requests create a `pending` audit row and dispatch a queue job. Run a worker locally with:

```bash
php artisan queue:work --tries=3
```

The scheduler queues a rolling three-day sync for every active ad account every five minutes. Production must run Laravel's scheduler; a local one-off scheduled sync can be queued with:

```bash
php artisan meta:sync --account=1 --from=2026-08-01 --to=2026-08-02
```

The Meta client follows cursor pagination, retries rate-limit and transient failures, extracts configured lead action types, and preserves previously synced metrics when a run fails.

## Checks

```bash
composer test
vendor/bin/pint --test
```

## MySQL With Docker

From the repository root:

```bash
docker compose -f docker/compose.yaml up -d
```

The development database listens on port `3307`, avoiding a collision with a local XAMPP MySQL service on `3306`.
