# Meta Ads Billing Dashboard

Workspace for a Master Admin Portal, a client web portal, a private mobile client app, and a Laravel API. It tracks Meta campaign performance and a shared recharge balance per client.

The current agreed scope is:

- Master Admin Portal for Meta credentials, campaign assignment, CPL adjustments, recharges, and client access
- Client web portal and mobile app with safe read-only reporting
- Laravel web and REST API with MySQL-compatible database migrations
- Multiple Meta Marketing API connections and campaign synchronization
- Shared client recharge wallet across all of a client's campaigns
- Final client CPL: `Actual CPL + Tax + Custom Amount`

## Documentation

- [Product Requirements](docs/PRD.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Database Design](docs/DATABASE.md)
- [API Contract](docs/API.md)
- [Calculation Rules](docs/CALCULATIONS.md)
- [Deployment Guide](docs/DEPLOYMENT.md)

## Implementation Status

Phases 1 through 8 are complete, and the web-master reprioritization is in progress. The backend now includes:

- Laravel 12 and Sanctum mobile API authentication
- Role-aware users and standard JSON responses
- MySQL-compatible migrations for all documented domain entities
- Eloquent models and relationships
- Repeatable synthetic seed data
- SQLite-backed automated tests
- Optional MySQL 8.4 Docker development service
- Decimal-safe billing formulas with explicit half-up rounding
- Campaign calculation previews with date-bounded metrics and payment totals
- Mockable Meta Marketing API client with cursor pagination and rate-limit retries
- Queued manual and hourly scheduled Meta synchronization
- Idempotent campaign and daily metric upserts with sync-run audit history
- Filterable dashboard summary with exact cross-campaign billing totals
- Paginated campaign rows with performance and billing metrics
- Campaign detail responses with client-safe performance data
- Billing settings update API with preview-period validation
- Payment list, create, and admin-only void APIs
- Project-campaign consistency checks and immutable payment audit records
- Session-authenticated web admin portal at `/login`
- Web-only master CPL and billing-settings preview/save workflow for admins
- Shared client-account view: active recharges less calculated campaign deductions

The Android app now includes:

- Flutter 3.44 Android project foundation with Material 3 styling
- Dio API client with standard envelope parsing and typed errors
- Bearer token injection and global expired-session handling
- Android secure storage for the Sanctum access token
- Login, session restoration, logout, and protected routing
- Live overview, campaign performance, and client-safe billing screens
- Shared preset and custom reporting date filters
- Searchable and status-filtered campaign list
- Pull-to-refresh, pagination, and complete async states
- Responsive metric and campaign layouts tested at Android phone width
- Campaign detail with campaign-safe performance data
- Billing screen with available balance, last recharge, daily deductions, recharge history, and date filters
- Automatic overview and campaign-list refresh when the app returns to foreground
- Overview, campaigns, and account navigation shell
- Emulator-safe local API configuration through `API_BASE_URL`
- Unit and widget tests plus a compiled debug APK

See [backend/README.md](backend/README.md) for API setup and [mobile/README.md](mobile/README.md) for Android commands.

## Operating Model

- Add Meta connections, clients, campaigns, CPL adjustments, and recharges in the Master Admin Portal.
- Meta provides actual spend and lead counts; all pricing adjustments are controlled manually in the Master Admin Portal.
- Client web and mobile experiences expose only safe results: amount spent, leads, final CPL, balance, deductions, and recharge history.

## Next Phase

Deploy the Laravel app and API to a public HTTPS domain, then set the mobile app's `API_BASE_URL` to that URL before producing the release APK.
