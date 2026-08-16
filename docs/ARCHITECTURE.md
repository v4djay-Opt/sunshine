# Architecture

## Overview

The system uses a secure backend-centered architecture:

```text
Web Master Portal <-> Laravel Web/API Backend <-> MySQL
                          ^              |
                          |              v
Flutter Android App ------+      Meta Marketing API
```

The web portal and Android app share one backend and database. The web portal is the master for billing adjustments; the Android app never communicates directly with Meta and only reads the Laravel API. Meta access tokens, app secrets, sync jobs, and calculation rules stay on the backend.

### Web Master Portal

Responsibilities:

- Authenticate staff with Laravel's session guard.
- Show the campaign master list in a browser.
- Allow only admins to preview and save billing adjustments.
- Persist master settings in the same tables returned to Android.

## Components

### Flutter Android App

Responsibilities:

- Authenticate users.
- Store API token using secure storage.
- Render dashboard, campaign, billing, payment, report, and settings screens.
- Read dashboard, billing, and payment data through the API.
- Show loading, empty, and error states.
- Support private APK installation and future updates.

Recommended libraries:

- Riverpod or Bloc for state management
- Dio for HTTP
- Flutter Secure Storage for API token
- Material 3 for UI
- Intl for currency and date formatting

### Laravel API

Responsibilities:

- Authenticate and authorize users.
- Store business data in MySQL.
- Fetch campaign metrics from Meta.
- Normalize Meta metrics into internal tables.
- Run billing calculations.
- Store calculation snapshots.
- Serve dashboard and report APIs.
- Generate PDF and Excel/CSV exports.
- Log sync and application errors.

Recommended Laravel capabilities:

- Sanctum for API authentication
- Form Request classes for validation
- Policies or gates for authorization
- Queues for Meta sync jobs and report generation
- Scheduler for recurring sync
- Eloquent models and migrations
- Feature and unit tests

### MySQL Database

Responsibilities:

- Store users, roles, projects, ad accounts, campaigns, daily metrics, billing settings, payments, calculation snapshots, and sync runs.
- Preserve historical calculation results.
- Prevent duplicate metric imports for the same campaign and date.

### Meta Marketing API

Responsibilities:

- Provide campaign metadata.
- Provide campaign performance insights for selected date ranges.

Notes:

- Exact API version, permission names, and app-review requirements must be checked during the Meta integration phase.
- The Graph API version is configured with `META_GRAPH_API_VERSION`; production upgrades do not require source changes.
- Production tokens must be stored as environment variables or encrypted backend storage.
- Tokens must never be returned to the Android app.
- Cursor pagination and transient/rate-limit retries are handled inside the Meta client implementation.

## Data Flow

### Campaign Sync

```text
Scheduled job or manual API call
-> Laravel sync service
-> Meta Marketing API
-> Normalize response
-> Upsert campaigns
-> Upsert daily metrics
-> Record sync run result
```

### Dashboard Read

```text
Android app requests dashboard with filters
-> Laravel validates access
-> Query projects, campaigns, metrics, settings, payments
-> Calculation engine computes totals
-> API returns summary and campaign rows
```

### Billing Update

```text
Admin uses web portal to preview billing setting changes
-> Laravel validates decimals and authorization
-> Calculation preview generated
-> User confirms save
-> Settings saved
-> Android refresh/reopen requests updated breakdown through the API
```

### Payment Entry

```text
Android app submits payment
-> Laravel validates amount, date, and reference
-> Payment transaction saved
-> Calculation recalculated
-> Calculation snapshot stored
-> API returns updated balance
```

## Environments

### Local Development

- Laravel API served locally
- MySQL in Docker
- Seeded data for tests
- Mock Meta API responses for automated tests

### Production

- Ubuntu VPS
- Nginx
- PHP-FPM
- MySQL
- HTTPS
- Laravel scheduler
- Laravel queue worker
- Database backups
- Environment-managed secrets

## Security Model

- Android app stores only the backend API token.
- Backend stores Meta credentials.
- Production API must use HTTPS.
- Role-based authorization protects web-master write actions and API endpoints.
- API validation rejects invalid decimal values and negative amounts where not allowed.
- Sensitive fields must be hidden from logs and API responses.
- Secrets are not committed to the repository.

## Error Handling

All API errors should use a consistent JSON structure:

```json
{
  "success": false,
  "message": "Human-readable error",
  "errors": {},
  "meta": {}
}
```

Meta sync errors must be recorded without deleting previously synced metrics.

## Testing Strategy

- Unit tests for calculation rules.
- Feature tests for authentication and authorization.
- Feature tests for billing settings and payment APIs.
- Integration-style tests with mocked Meta responses.
- Export tests that verify totals match the calculation engine.
- Flutter unit and widget tests for dashboard and form behavior.

## Deployment Shape

The first release should produce:

- Deployed Laravel web portal and API on VPS
- Configured MySQL database
- HTTPS endpoint
- Scheduled Meta sync
- Private signed Android APK
- Installation instructions for trusted devices
