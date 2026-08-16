# Calculation Rules

## Purpose

The calculation engine converts campaign metrics and manual billing settings into payable amount and outstanding balance.

All calculations must use decimal arithmetic. Do not use binary floating-point types for money.

## Inputs

### Synced Metrics

| Field | Source | Notes |
| --- | --- | --- |
| amount_spent | Meta metrics | Total spend for selected period |
| total_leads | Meta metrics | Lead count for selected period |
| impressions | Meta metrics | Used for reporting |
| reach | Meta metrics | Used for reporting |
| clicks | Meta metrics | Used for reporting |

### Manual Billing Values

| Field | Source | Notes |
| --- | --- | --- |
| fixed_billing_cpl | User input | Agreed client billing CPL |
| gst_percentage | User input | Example: 18.00 |
| previous_balance | User input | Balance carried forward |
| additional_charges | User input | Extra billing amount |
| discount | User input | Discount amount |

### Payments

| Field | Source | Notes |
| --- | --- | --- |
| amount_received | Payment transactions | Sum of active payments for selected scope |

## Formulas

### Actual CPL

```text
actual_cpl = amount_spent / total_leads
```

If total_leads is 0:

```text
actual_cpl = 0
```

### Base Billing

```text
base_billing = total_leads * fixed_billing_cpl
```

### GST Amount

```text
gst_amount = base_billing * gst_percentage / 100
```

### Subtotal

```text
subtotal = base_billing + gst_amount + additional_charges - discount
```

Subtotal should not become negative unless an admin explicitly allows credit handling in a future version.

### Total Payable

```text
total_payable = previous_balance + subtotal
```

### Amount Received

```text
amount_received = sum(active payment.amount)
```

Payments are transactions. They are not overwritten. For a campaign calculation:

- Include active project-level payments where the payment has no campaign assignment.
- Include active payments assigned directly to the selected campaign.
- Include only payments whose payment date is inside the selected billing period.
- Exclude void payments and payments assigned to other campaigns.

Dashboard aggregation must calculate project totals directly rather than summing campaign payment totals, because the same project-level payment may be visible in more than one campaign preview.

### Balance

```text
balance = total_payable - amount_received
```

## Worked Example

Inputs:

```text
total_leads = 200
amount_spent = 21648.00
fixed_billing_cpl = 135.00
gst_percentage = 18.00
previous_balance = 5000.00
additional_charges = 0.00
discount = 0.00
amount_received = 20000.00
```

Calculations:

```text
actual_cpl = 21648.00 / 200 = 108.2400
base_billing = 200 * 135.00 = 27000.00
gst_amount = 27000.00 * 18.00 / 100 = 4860.00
subtotal = 27000.00 + 4860.00 + 0.00 - 0.00 = 31860.00
total_payable = 5000.00 + 31860.00 = 36860.00
balance = 36860.00 - 20000.00 = 16860.00
```

## Rounding

Recommended rules:

- Store money values with 2 decimal places.
- Store rate values such as CPL, CPC, CPM, and CTR with 4 decimal places.
- Round half up for display values.
- Keep intermediate decimal precision until final storage.
- Display INR values using Indian number grouping.

Example display:

```text
INR 1,23,456.78
```

## Validation Rules

### fixed_billing_cpl

- Required.
- Must be greater than or equal to 0.
- Maximum 2 decimal places.

### gst_percentage

- Required.
- Must be between 0 and 100.
- Maximum 2 decimal places.

### previous_balance

- Required.
- Can be 0 or positive.
- Negative values are not allowed in MVP.

### additional_charges

- Required.
- Must be 0 or positive.

### discount

- Required.
- Must be 0 or positive.
- Cannot exceed base_billing + gst_amount + additional_charges unless admin credit support is added later.

### payment amount

- Required.
- Must be greater than 0.

## Snapshot Rules

Create a calculation snapshot when:

- Billing settings are saved.
- A payment is created.
- A payment is voided.
- A report is generated.
- Admin explicitly saves a calculation.

Preview calculations may be returned by API without storing a final snapshot, but previews should be identifiable in logs during debugging.

The calculation preview API does not create a snapshot.

## Project-Level vs Campaign-Level Payments

Recommended default:

- Payments are project-level.
- Campaigns belong to projects.
- Reports can allocate or display project payment totals against the project balance.

Reason:

- Clients usually pay against a project or account, not a single campaign.
- This avoids confusing payment splits when one project has multiple campaigns.

Campaign-level payments are supported in the schema for flexibility, but the MVP UI should prefer project-level payments.

## Edge Cases

### Zero Leads

- actual_cpl must be 0.
- base_billing must be 0 unless a future fixed-fee rule is added.
- No divide-by-zero error is allowed.

### No Billing Settings

Use default values:

```text
fixed_billing_cpl = 0.00
gst_percentage = 18.00
previous_balance = 0.00
additional_charges = 0.00
discount = 0.00
```

### Meta Sync Failure

- Keep the last successful metrics.
- Show sync error separately.
- Do not erase campaign metrics because of a failed sync.

### Refunded or Reversed Payment

In MVP:

- Void the payment.
- Create a new correction payment if needed.
- Do not hard-delete payment rows.

## Test Cases

Required calculation tests:

- Normal campaign with leads and GST.
- Zero leads.
- Decimal CPL.
- Discount applied.
- Additional charges applied.
- Previous balance applied.
- Multiple payments summed.
- Voided payment excluded.
- Discount exceeding allowed maximum rejected.
- INR formatting handled at presentation layer.
