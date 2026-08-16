# API Contract

## Base URL

Local development:

```text
http://localhost:8000/api
```

Production:

```text
https://api.example-domain.com/api
```

The production URL will be finalized during deployment.

## Response Format

Success:

```json
{
  "success": true,
  "data": {},
  "message": null,
  "meta": {}
}
```

Error:

```json
{
  "success": false,
  "data": null,
  "message": "Human-readable error",
  "errors": {},
  "meta": {}
}
```

## Authentication

### POST /login

Logs in a user.

Request:

```json
{
  "email": "admin@example.com",
  "password": "password"
}
```

Response:

```json
{
  "success": true,
  "data": {
    "token": "plain-text-api-token",
    "user": {
      "id": 1,
      "name": "Admin",
      "email": "admin@example.com",
      "role": "admin"
    }
  },
  "message": "Login successful",
  "meta": {}
}
```

### POST /logout

Revokes the current API token.

## Dashboard

### GET /dashboard/summary

Returns summary totals for selected filters.

Query parameters:

| Name | Required | Notes |
| --- | --- | --- |
| date_filter | no | today, yesterday, last_7_days, this_month, lifetime, custom |
| date_from | conditional | Required when date_filter is custom |
| date_to | conditional | Required when date_filter is custom |
| project_id | no | Filter by project |
| meta_ad_account_id | no | Filter by ad account |

Behavior:

- `date_filter` defaults to `today`.
- `lifetime` starts at the earliest metric available for the filtered campaigns.
- Active project-level and campaign-level payments are counted once in summary totals.

Response data:

```json
{
  "date_from": "2026-08-01",
  "date_to": "2026-08-01",
  "totals": {
    "spend": "16886.02",
    "leads": 156,
    "actual_cpl": "108.2437",
    "base_billing": "21067.80",
    "gst_amount": "3792.20",
    "previous_balance": "0.00",
    "additional_charges": "0.00",
    "discount": "0.00",
    "total_payable": "24860.00",
    "amount_received": "0.00",
    "balance": "24860.00"
  }
}
```

## Campaigns

### GET /campaigns

Returns paginated campaign rows with performance and billing summary.

Query parameters:

| Name | Required | Notes |
| --- | --- | --- |
| page | no | Default 1 |
| per_page | no | Default 20 |
| search | no | Campaign name search |
| status | no | Campaign status |
| project_id | no | Filter by project |
| meta_ad_account_id | no | Filter by ad account |
| date_filter | no | today, yesterday, last_7_days, this_month, lifetime, custom |
| date_from | conditional | Required when custom |
| date_to | conditional | Required when custom |

Response item:

```json
{
  "id": 10,
  "name": "Palm Street Campaign",
  "status": "ACTIVE",
  "project": {
    "id": 1,
    "name": "Palm Street"
  },
  "metrics": {
    "spend": "16886.02",
    "leads": 156,
    "actual_cpl": "108.2437",
    "impressions": 50000,
    "reach": 36000,
    "clicks": 1200,
    "cpc": "14.0717",
    "cpm": "337.7204",
    "ctr": "2.4000"
  },
  "billing": {
    "fixed_billing_cpl": "135.05",
    "base_billing": "21067.80",
    "gst_amount": "3792.20",
    "total_payable": "24860.00",
    "amount_received": "0.00",
    "balance": "24860.00"
  },
  "last_synced_at": "2026-08-01T08:00:00Z"
}
```

### GET /campaigns/{id}

Returns detailed campaign metrics, billing settings, calculation breakdown, and payment history.

The response also includes:

- project and Meta ad-account identity
- selected date range
- latest calculation snapshot
- latest Meta sync status for the campaign's ad account
- active and void project/campaign payment history for the selected period

Pagination for `GET /campaigns` is returned in `meta.pagination` with `current_page`, `per_page`, `last_page`, and `total`.

### PUT /campaigns/{id}/billing-settings

Updates billing settings.

Authorization:

- admin
- billing_operator if granted write access

Request:

```json
{
  "fixed_billing_cpl": "135.05",
  "gst_percentage": "18.00",
  "previous_balance": "5000.00",
  "additional_charges": "0.00",
  "discount": "0.00",
  "internal_notes": "Agreed CPL for August",
  "date_from": "2026-08-01",
  "date_to": "2026-08-31"
}
```

`date_from` and `date_to` are required so the backend can validate the saved
values against the same calculation preview shown to the user.

Response:

```json
{
  "success": true,
  "data": {
    "settings": {},
    "calculation": {}
  },
  "message": "Billing settings updated",
  "meta": {}
}
```

### POST /campaigns/{id}/calculation-preview

Returns a calculation preview without saving a snapshot as a final record.

Authorization:

- admin
- billing_operator

Request:

```json
{
  "fixed_billing_cpl": "135.05",
  "gst_percentage": "18.00",
  "previous_balance": "5000.00",
  "additional_charges": "0.00",
  "discount": "0.00",
  "date_from": "2026-08-01",
  "date_to": "2026-08-31"
}
```

Payment behavior:

- Sums active project-level and campaign-level payments inside the requested date range.
- Excludes void payments, out-of-period payments, and payments assigned to other campaigns.

Response data:

```json
{
  "campaign": {
    "id": 10,
    "name": "Palm Street Campaign"
  },
  "date_from": "2026-08-01",
  "date_to": "2026-08-31",
  "payment_scope": "project_and_campaign",
  "calculation": {
    "total_spend": "21648.00",
    "total_leads": 200,
    "actual_cpl": "108.2400",
    "fixed_billing_cpl": "135.00",
    "base_billing": "27000.00",
    "gst_percentage": "18.00",
    "gst_amount": "4860.00",
    "previous_balance": "5000.00",
    "additional_charges": "0.00",
    "discount": "0.00",
    "subtotal": "31860.00",
    "total_payable": "36860.00",
    "amount_received": "20000.00",
    "balance": "16860.00"
  }
}
```

## Payments

### GET /payments

Returns payment history.

Query parameters:

| Name | Required | Notes |
| --- | --- | --- |
| project_id | no | Filter by project |
| campaign_id | no | Filter by campaign |
| date_from | no | Payment date start |
| date_to | no | Payment date end |
| status | no | active or void |
| page | no | Default 1 |
| per_page | no | Default 20, maximum 100 |

Pagination is returned in `meta.pagination`.

### POST /payments

Creates a payment transaction.

Request:

```json
{
  "project_id": 1,
  "campaign_id": null,
  "amount": "25000.00",
  "payment_date": "2026-08-01",
  "payment_mode": "bank_transfer",
  "reference_number": "UTR123",
  "notes": "First payment"
}
```

Validation:

- amount must be greater than 0.
- project_id or campaign_id must be present.
- payment_date must be a valid date.
- payment_mode is required.
- if both project_id and campaign_id are supplied, the campaign must belong to the project.

Authorization:

- admin
- billing_operator

### POST /payments/{id}/void

Voids a payment without deleting it.

Authorization:

- admin only

Voiding changes the transaction status without deleting its audit record.
Voided amounts are excluded from received and balance totals.

## Meta Sync

### POST /meta/sync

Starts a manual Meta sync.

Authorization:

- admin only
- Sanctum bearer token required

Request:

```json
{
  "meta_ad_account_id": 1,
  "date_from": "2026-08-01",
  "date_to": "2026-08-01"
}
```

Response:

```json
{
  "success": true,
  "data": {
    "sync_run_id": 101,
    "status": "pending"
  },
  "message": "Sync queued",
  "meta": {}
}
```

The endpoint returns HTTP `202`. It creates a pending sync run and dispatches the work to the configured Laravel queue.

### GET /sync-status

Returns recent sync runs and the latest status by ad account.

Authorization:

- authenticated users

Response data contains:

- `recent_runs`: up to 25 newest sync attempts
- `latest_by_account`: each configured ad account with its latest sync run and last successful sync timestamp

## Reports

### GET /reports/campaigns

Returns campaign report data.

Query parameters:

| Name | Required | Notes |
| --- | --- | --- |
| date_filter | no | today, yesterday, last_7_days, this_month, lifetime, custom |
| date_from | conditional | Required when custom |
| date_to | conditional | Required when custom |
| project_id | no | Filter by project |
| campaign_id | no | Filter by campaign |
| format | no | json, csv, xlsx, pdf |

The report totals must be produced by the same calculation engine used by dashboard APIs.

## Settings

### GET /projects

Returns available projects.

### POST /projects

Creates a project.

Authorization:

- admin only

### GET /meta-ad-accounts

Returns configured Meta ad accounts.

### POST /meta-ad-accounts

Creates a Meta ad account reference.

Authorization:

- admin only

## Status Codes

| Code | Meaning |
| --- | --- |
| 200 | Success |
| 201 | Created |
| 400 | Invalid request |
| 401 | Not authenticated |
| 403 | Not authorized |
| 404 | Resource not found |
| 422 | Validation failed |
| 429 | Rate limited |
| 500 | Server error |
