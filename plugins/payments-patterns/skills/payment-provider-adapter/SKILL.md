---
name: payment-provider-adapter
description: Structure payment provider integrations (mobile money, cards, wallets, hosted pages) behind one gateway contract with routing, quoting, payer return and sandbox that behave like live. Use when adding a payment provider, changing how a provider is chosen or priced, debugging a payment that ends on the wrong page, or building a sandbox mode.
---

# Payment provider adapter

## One contract per direction
`PayinGateway::initiate(Payin): array`, `PayoutGateway::disburse(Payout)`, a status poller, a
webhook parser. Each provider implements them; a factory returns the right one (and the sandbox one
in sandbox mode).

## Always say whether the payer is redirected
`initiate()` returns a `redirect_url` key **always**: the URL when the payer must go to a page
(card, hosted checkout, wallet apps), explicit `null` for a push (mobile money prompt). Don't let
clients guess from another field: some providers put a URL in their token even for push payments.

## Routing in one place
A router returns ordered candidates for (merchant, operator, country). Initiation **and** quoting
use it. A quote that reads a default provider column prices the wrong provider and fails for
operators that provider lacks. Exceptions (e.g. cards on a single provider) are explicit.
Failover to the next candidate only on deterministic refusals, never on timeouts (the first
attempt may still succeed).

## Payer return
One resolver decides where the payer lands after a redirect: the payment's own `return_url` /
`cancel_url`, then its source's (hosted checkout, payment link), then a default page; it appends
status and reference. Save `return_url` **before** calling the provider: the payer can come back
before your post-call code runs.

## Sandbox like live
- Sandbox redirect URLs are real pages that settle the payment when the tester clicks through, and
  go through the same return resolver.
- A sandbox payment waiting for a redirect is not settled on a timer.
- Magic test numbers decide the outcome; the decision is applied when the page is used.
- Sandbox operator lookup by operator and country, never pinned to one provider; keep disabled
  rows so they report "disabled", not "missing".

## Money safety
- Know which payouts are automatic and which are paid by hand; a manual "processing" payout means
  nobody paid it yet.
- Provider credentials encrypted at rest, masked in responses, never logged.
- Webhooks authenticated ([webhook-authentication](../../../laravel-security/skills/webhook-authentication/SKILL.md));
  no tenant-supplied base URL (SSRF).
- Every rule gets a feature test named next to it; tests never reach a real provider.
