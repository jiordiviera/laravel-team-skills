---
name: prepaid-usage-wallet
description: Design a prepaid credit wallet that charges usage fees (per transaction or per call) with included quotas, overdraft and grace period, idempotent charging and an append-only ledger. Use when billing usage from a balance, building top-ups, quotas or low-balance alerts.
---

# Prepaid usage wallet

## Data
- `wallet_settings` per customer: plan, currency, `overdraft_limit`, `low_balance_threshold`,
  `grace_started_at`, `low_balance_notified_at`, fallback options.
- `credit_entries`: **append-only ledger** (ULID, customer, signed `amount`, currency, `type` among
  TOPUP, USAGE_FEE, SUBSCRIPTION_GRANT, ADJUSTMENT, REFUND, description, metadata, `created_by`).
  The balance is the sum, never a mutable column (or a cached sum rebuilt from the ledger).
- `usage_reference` nullable **unique** on the ledger: charging the same transaction twice is
  impossible, whatever retries or observers do.

## Pricing
Tariffs: base per plan, overridable per customer. Fee = fixed, percentage or hybrid with min/max.
Cache the effective tariff with a versioned key; bump the version when a base rule changes,
delete the customer key when an override changes; give admins a "clear pricing cache" action.

## Gate before usage
`canUse(customer)` is true when: postpaid, or within the monthly included quota, or
`balance >= -overdraft_limit` and the grace period (e.g. 48 h from going negative) has not expired.
When blocked: fall back to another mode only if the customer allowed it, else refuse with a clear
error (HTTP 402).

## Charge after success
On the success event: compute the fee, insert the ledger entry with the usage reference (unique),
store the fee on the transaction, start the grace period if the balance goes below zero, send one
low-balance alert per crossing.

## Top-up and adjustments
- Top-up from another balance in **one DB transaction** (debit there, credit here).
- Admin adjustments need a reason, a second factor and an audit entry.
- A credit that brings the balance back to zero or above clears the grace period.

## Open questions to settle with product
Monthly subscription debit, refund of the fee when the underlying payment is refunded, what happens
at the end of grace. Don't implement a guess.
