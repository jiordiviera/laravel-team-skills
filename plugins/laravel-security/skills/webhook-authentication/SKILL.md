---
name: webhook-authentication
description: Authenticate incoming webhooks and signed redirects/launch URLs in a Laravel app (HMAC signatures, per-tenant or per-transaction secrets, replay protection, provider callbacks that cannot be signed) and send signed outgoing webhooks. Use when adding a webhook endpoint, a provider callback, a signed app launch URL, or reviewing one.
---

# Webhook authentication

## Incoming webhooks
1. **Verify before doing anything** (no DB write, no log of the body before the check).
2. HMAC-SHA256 over the **raw body** (not the re-encoded JSON), compared with `hash_equals`.
3. Timestamp in the signed payload or a header; refuse anything older than a few minutes;
   store processed event IDs to refuse replays (unique index = idempotency).
4. Secret per sender: one per tenant, per connection, or per integration. Never a shared global
   secret that every tenant knows.
5. When a webhook belongs to one tenant's own provider account, route it to an endpoint that
   identifies that account (`/webhooks/connections/{provider}/{connection}/{token}`), and refuse
   the global endpoint for that tenant's transactions. A connection must never settle another
   connection's transaction.
6. Treat the payload as a hint: fetch the authoritative status from the provider's API with the
   right credentials when one exists.

## Providers that cannot sign
Some payment providers only call a URL you give them, without signature. Then:
- put an unguessable per-transaction token in the callback URL, e.g.
  `hash_hmac('sha256', $connectionId.'|'.$reference, $secret)`, checked with `hash_equals`;
- never expose that token in API responses or logs;
- still confirm the status with the provider when it has a status API (some refuse status checks
  in the first minute: retry with back-off).

## Signed launch URLs (apps embedded in an iframe, OAuth-like installs)
- Sign a canonical query (sorted keys, `http_build_query`), compare in constant time on the raw
  query segments.
- Only parameters **before** the signature are signed; refuse a signed key repeated after it.
- Enforce a max age on the timestamp.
- The tenant ID comes from the verified signature or session, never from body or query.

## Outgoing webhooks
- Sign with a per-endpoint secret, include a timestamp and an event ID, document the check.
- Deliver through the SSRF guard ([outbound-http-ssrf](../outbound-http-ssrf/SKILL.md)), no
  redirects, short timeouts, retries with back-off, and a "test" button that returns only the
  status code.
