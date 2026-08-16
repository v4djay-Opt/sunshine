# Database Design

## Principles

- Use decimal columns for money and rates.
- Use immutable payment transactions instead of overwriting received totals.
- Store calculation snapshots for audit and debugging.
- Keep Meta external IDs separate from local primary keys.
- Use unique constraints to avoid duplicate synced metrics.

## Tables

### users

Stores application users.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint unsigned | Primary key |
| name | varchar(120) | User name |
| email | varchar(190) | Unique |
| password | varchar(255) | Hashed |
| role | enum | admin, billing_operator, viewer |
| is_active | boolean | Defaults true |
| last_login_at | timestamp nullable | Last login time |
| created_at | timestamp |  |
| updated_at | timestamp |  |

### projects

Groups campaigns and payments by client/project.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint unsigned | Primary key |
| name | varchar(160) | Project name |
| client_name | varchar(160) nullable | Client or company |
| status | enum | active, paused, archived |
| notes | text nullable | Internal notes |
| created_at | timestamp |  |
| updated_at | timestamp |  |

### meta_ad_accounts

Stores Meta ad account references.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint unsigned | Primary key |
| project_id | bigint unsigned | FK to projects |
| meta_ad_account_id | varchar(80) | External Meta ad account ID |
| name | varchar(160) | Account name |
| currency | char(3) | Example: INR |
| timezone_name | varchar(80) nullable | Meta account timezone |
| is_active | boolean | Defaults true |
| last_synced_at | timestamp nullable | Last successful account sync |
| created_at | timestamp |  |
| updated_at | timestamp |  |

Unique index:

- meta_ad_account_id

### campaigns

Stores campaign metadata.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint unsigned | Primary key |
| project_id | bigint unsigned | FK to projects |
| meta_ad_account_id | bigint unsigned | FK to meta_ad_accounts |
| meta_campaign_id | varchar(80) | External Meta campaign ID |
| name | varchar(255) | Campaign name |
| status | varchar(40) | Meta campaign status |
| objective | varchar(80) nullable | Campaign objective |
| started_at | timestamp nullable | Meta start time |
| stopped_at | timestamp nullable | Meta stop time |
| last_synced_at | timestamp nullable | Last successful campaign sync |
| created_at | timestamp |  |
| updated_at | timestamp |  |

Unique index:

- meta_campaign_id

### campaign_daily_metrics

Stores synced daily performance metrics.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint unsigned | Primary key |
| campaign_id | bigint unsigned | FK to campaigns |
| metric_date | date | Date represented by this row |
| spend | decimal(14,2) | Amount spent |
| leads | int unsigned | Lead count |
| impressions | int unsigned | Impression count |
| reach | int unsigned | Reach count |
| clicks | int unsigned | Click count |
| cpc | decimal(14,4) nullable | Cost per click from Meta or computed |
| cpm | decimal(14,4) nullable | Cost per thousand impressions |
| ctr | decimal(10,4) nullable | Click-through rate percentage |
| raw_meta_payload | json nullable | Optional debugging payload |
| created_at | timestamp |  |
| updated_at | timestamp |  |

Unique index:

- campaign_id, metric_date

### campaign_billing_settings

Stores the latest billing settings for a campaign.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint unsigned | Primary key |
| campaign_id | bigint unsigned | FK to campaigns |
| fixed_billing_cpl | decimal(14,2) | Manual billing CPL |
| gst_percentage | decimal(5,2) | Example: 18.00 |
| previous_balance | decimal(14,2) | Balance carried forward |
| additional_charges | decimal(14,2) | Extra charges |
| discount | decimal(14,2) | Discount amount |
| internal_notes | text nullable | Internal notes |
| effective_from | date nullable | Optional start date |
| created_by | bigint unsigned | FK to users |
| updated_by | bigint unsigned nullable | FK to users |
| created_at | timestamp |  |
| updated_at | timestamp |  |

Index:

- campaign_id

### payments

Stores payment transactions.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint unsigned | Primary key |
| project_id | bigint unsigned nullable | FK to projects |
| campaign_id | bigint unsigned nullable | FK to campaigns |
| amount | decimal(14,2) | Payment amount |
| payment_date | date | Date received |
| payment_mode | varchar(60) nullable | Cash, bank transfer, UPI, etc. |
| reference_number | varchar(120) nullable | Optional reference |
| notes | text nullable | Internal notes |
| status | enum | active, void |
| created_by | bigint unsigned | FK to users |
| voided_by | bigint unsigned nullable | FK to users |
| voided_at | timestamp nullable | Void timestamp |
| created_at | timestamp |  |
| updated_at | timestamp |  |

Rule:

- Either project_id or campaign_id must be present.
- Active payment records are summed for total received.

### calculation_snapshots

Stores computed billing results at important moments.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint unsigned | Primary key |
| project_id | bigint unsigned nullable | FK to projects |
| campaign_id | bigint unsigned nullable | FK to campaigns |
| date_from | date nullable | Filter start |
| date_to | date nullable | Filter end |
| total_spend | decimal(14,2) | Spend for period |
| total_leads | int unsigned | Leads for period |
| actual_cpl | decimal(14,4) | Spend divided by leads |
| fixed_billing_cpl | decimal(14,2) | Billing CPL used |
| base_billing | decimal(14,2) | Leads multiplied by fixed CPL |
| gst_percentage | decimal(5,2) | GST percentage used |
| gst_amount | decimal(14,2) | GST amount |
| previous_balance | decimal(14,2) | Carried balance |
| additional_charges | decimal(14,2) | Extra charges |
| discount | decimal(14,2) | Discount |
| subtotal | decimal(14,2) | Base plus GST plus charges minus discount |
| total_payable | decimal(14,2) | Previous balance plus subtotal |
| amount_received | decimal(14,2) | Sum of active payments |
| balance | decimal(14,2) | Outstanding balance |
| source | enum | preview, billing_setting_save, payment_save, report |
| created_by | bigint unsigned nullable | FK to users |
| created_at | timestamp |  |

Index:

- campaign_id, created_at
- project_id, created_at

### meta_sync_runs

Stores sync attempts and results.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint unsigned | Primary key |
| meta_ad_account_id | bigint unsigned nullable | FK to meta_ad_accounts |
| requested_by | bigint unsigned nullable | FK to users |
| sync_type | enum | manual, scheduled |
| date_from | date nullable | Sync start |
| date_to | date nullable | Sync end |
| status | enum | pending, running, success, failed |
| started_at | timestamp nullable |  |
| finished_at | timestamp nullable |  |
| campaigns_synced | int unsigned | Defaults 0 |
| metrics_synced | int unsigned | Defaults 0 |
| error_message | text nullable | Error summary |
| raw_error | json nullable | Structured error detail |
| created_at | timestamp |  |
| updated_at | timestamp |  |

## Relationships

```text
Project 1 -> many MetaAdAccounts
Project 1 -> many Campaigns
MetaAdAccount 1 -> many Campaigns
Campaign 1 -> many CampaignDailyMetrics
Campaign 1 -> many CampaignBillingSettings
Campaign 1 -> many Payments
Project 1 -> many Payments
Campaign/Project 1 -> many CalculationSnapshots
MetaAdAccount 1 -> many MetaSyncRuns
User 1 -> many created records
```

## Seed Data

The local development database should include:

- Admin user
- Example project
- Example Meta ad account
- Several campaigns
- Daily metrics for common date filters
- Billing settings
- Payment history

Seed data must not contain real Meta tokens or real client-sensitive information.
