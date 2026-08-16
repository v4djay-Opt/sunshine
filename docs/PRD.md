# Product Requirements

## Product

Meta Ads Billing Dashboard is a private internal tool for viewing Meta campaign performance and calculating client billing from campaign lead counts and manually configured billing rules.

The system has three connected parts:

- Laravel web master portal for billing adjustments
- Flutter Android app distributed as a private signed APK for read-only viewing
- Laravel backend API connected to MySQL and Meta Marketing API

The app is not intended for Play Store publishing in the first release.

## Problem

Campaign spend, lead counts, tax, custom CPL adjustments, and client recharges are currently difficult to reconcile in one place. The user needs a reliable dashboard that combines Meta campaign performance with custom billing calculations.

## Goals

- Show campaign performance from Meta ad accounts.
- Show spend, leads, actual CPL, CPC, CPM, CTR, impressions, reach, and clicks.
- Support Today, Yesterday, Last 7 Days, This Month, Lifetime, and custom date range filters.
- Let admins set master billing values in the web portal.
- Calculate payable amount and outstanding balance automatically.
- Store calculation snapshots for auditability.
- Store payment history instead of overwriting received amounts.
- Maintain one client recharge account shared by all campaigns belonging to that client.
- Export reports as PDF and Excel/CSV in a later phase.
- Keep Meta credentials only on the backend.
- Build the Android app for private APK installation.

## Non-Goals

- No Google Play Store release in the first version.
- No CRM module.
- No individual lead details.
- No lead status pipeline.
- No call, WhatsApp, follow-up, employee assignment, or lead notes.
- No Meta token stored inside the Android app.
- No public multi-tenant SaaS behavior in the first version.

## Users

### Admin

- Can view all projects, ad accounts, and campaigns.
- Can update billing settings in the web portal.
- Can add payments.
- Can trigger Meta sync.
- Can view reports.
- Can manage users.

### Billing Operator

- Can view campaigns and billing summaries.
- Can add payments if permitted.
- Can preview calculations.

### Viewer

- Can view dashboards and reports.
- Cannot change settings, payments, or sync configuration.

## Core Entities

- User
- Project
- Meta Ad Account
- Campaign
- Campaign Daily Metric
- Campaign Billing Setting
- Payment
- Calculation Snapshot
- Sync Run

## Functional Requirements

### Authentication

- Users log in with email and password.
- The API returns a secure token for app requests.
- Tokens are stored securely on the Android device.
- Roles determine access to write actions.

### Dashboard Summary

The dashboard must show totals for the selected filters:

- Total spend
- Total leads
- Actual average CPL
- Total base billing
- GST
- Additional charges
- Previous balance
- Total payable
- Total received
- Outstanding balance

### Campaign List

Each campaign row or card must show:

- Campaign name
- Campaign status
- Project or ad account
- Spend
- Leads
- Actual CPL
- Fixed billing CPL
- Billing amount
- Received amount
- Balance

Required interactions:

- Search by campaign name
- Filter by date range
- Filter by status
- Filter by project or ad account
- Pull to refresh in the Android app

### Campaign Detail

Campaign details must show:

- Performance metrics
- Billing settings
- Calculation breakdown
- Payment history relevant to the campaign or project
- Latest calculation snapshot
- Last Meta sync status

### Billing Settings

Editable fields:

- Fixed billing CPL
- GST percentage
- Previous balance
- Additional charges
- Internal notes

An admin must see a calculation preview before saving changes in the web portal. The Android app is read-only and does not expose adjustment controls.

### Payments

Payments must be stored as transactions.

Required fields:

- Project or campaign reference
- Amount
- Payment date
- Payment mode
- Notes
- Created by user

The system must calculate total received from active payment records.

### Client Accounts

A client account is represented by a project. A recharge is entered once at
the client level and is shared across all of that client's campaigns. The web
portal shows total recharge, total campaign deductions, and the remaining
client balance.

### Meta Sync

The backend must sync campaign performance from Meta.

Required data:

- Ad account
- Campaign ID
- Campaign name
- Campaign status
- Spend
- Leads
- Impressions
- Reach
- Clicks
- CPC
- CPM
- CTR

Sync requirements:

- Manual sync API
- Scheduled sync
- Date range support
- Pagination support
- Rate-limit handling
- Error logging
- Last successful sync timestamp

Exact Meta permissions and app-review requirements must be verified against current Meta documentation during the Meta integration phase.

### Reports

Reports are planned after dashboard and billing inputs are stable.

Required reports:

- Campaign performance report
- Billing breakdown
- Payment history
- Outstanding balance report

Required export formats:

- PDF
- Excel or CSV

## Screen List

- Splash
- Login
- Dashboard Summary
- Campaign List
- Campaign Detail
- Payment History
- Sync Status
- Reports
- Settings

## Quality Requirements

- Currency must use decimal arithmetic, not floating point.
- INR values must be formatted using Indian number grouping.
- Zero leads must never crash calculations.
- API responses must be consistent.
- Errors must be user-readable in the app and logged on the server.
- Tests must cover calculations and authorization-sensitive API paths.
- Secrets must never be committed.
- The app must work only over HTTPS in production.

## Development Milestones

1. Documentation and architecture
2. Laravel backend foundation
3. Calculation engine
4. Meta Marketing API integration
5. Dashboard APIs
6. Flutter Android foundation
7. Dashboard UI
8. Web master billing portal and read-only Android companion
9. Public HTTPS deployment, then reports and exports
10. Testing and audit
11. VPS deployment preparation
12. Private signed APK release

## MVP Acceptance Criteria

- Admin can log in.
- Admin can view campaign metrics synced from Meta or seeded test data.
- Admin can set the custom per-lead CPL adjustment in the web portal.
- Admin can add multiple payments.
- The system calculates total payable and outstanding balance accurately.
- The Android app shows read-only summary and campaign detail screens that reflect web master changes after refresh or reopen.
- Meta credentials are kept on the backend only.
- The release output is a private signed APK, not a Play Store submission.
