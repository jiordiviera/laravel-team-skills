---
name: ai-safe-prod-access
description: Rules for an AI assistant with access to production or staging (SSH, database, server files, cloud consoles, customer data) - read-only by default, explicit approval per write, backups, verification, masking. Use before any command on a server, any production query, or any change to live data, even a quick check.
---

# AI-safe production access

## Read-only by default
Reading logs, status and select queries is fine when the task needs it. **Every write needs an
explicit OK for that write**: database update or delete, file edit, restart, deploy, cache rebuild,
secret change. An OK does not carry over to the next change.

## Before a write
- Show exactly what changes and how many rows or files.
- Back up first (JSON export of the rows, copy of the file) and say where.
- Prefer the smallest reversible change.

## After a write
Verify (row counts, HTTP status, logs without new errors) and report what was done and where.

## Never
- `rm -rf`, wildcard deletes, or "cleanup" of things you did not create.
- Print, paste or commit a secret. Copy secrets between systems without displaying them.
- Change infrastructure owned by another team (servers, CI, DNS) without that team or the person
  you work for asking for it.
- Run a command as the wrong user: files left owned by root break the app later.

## Data
- Mask personal data in replies (`ja…@`, `+1 5…12`).
- Say whether times are UTC or local.
- Test accounts in production hold test data, but writes there still need an OK; check side
  effects (imports, notifications, webhooks to real customers).
