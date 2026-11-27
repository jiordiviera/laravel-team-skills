---
name: incident-response-playbook
description: Step-by-step playbook for a security incident on a Laravel/PHP web platform (stolen .env, SSRF, account takeover, leaked token, unknown admin actions) - contain, preserve evidence, scope, rotate, fix, communicate. Use as soon as something looks like an attack or a leak, before cleaning anything up.
---

# Incident response playbook

Every production write still needs a human's explicit OK
([ai-safe-prod-access](../../../team-workflow/skills/ai-safe-prod-access/SKILL.md)).

## 1. Contain (first hour)
- Close the entry point (disable the route or feature flag, bind the exposed admin API to a socket,
  revoke the token).
- Lock accounts the attacker used or created; revoke their sessions and OAuth tokens.
- Don't delete evidence yet.

## 2. Preserve evidence
- Copy web server access logs, application logs, audit/activity tables and third-party activity
  logs before rotation or retention removes them. Checksum, archive **off the server**.
- Export attacker-created rows to JSON before deleting them (without password hashes).
- Write a timeline in UTC.

## 3. Scope
- Which files were read (access logs of any file server the attacker set up, requests for `.env`).
- Which accounts were accessed: use authoritative tables (OAuth tokens, impersonation links),
  check that the session table's `user_id` type matches your user IDs (a bigint column with ULID
  users matches unrelated rows).
- Which secrets were in the stolen files: build the rotation list.
- Hosting and CI platforms: team activity logs, environment variable reads.
- Money: payouts created or changed, payout numbers added, pending transfers nobody paid.

## 4. Rotate
Secret manager first, deploy, verify, then retire old values. APP_KEY:
[app-key-rotation](../app-key-rotation/SKILL.md). Database users: allow only from app servers.
Platform variables: mark sensitive, never in client-side variables.

## 5. Fix
- On its own branch, with a test that fails without the fix, deployed the same day.
- Add the logs that were missing; add alerts.
- Write the remaining findings down with owners.

## 6. Communicate
Internal summary (what happened, fixed, remaining, owners). Customers and partners: decided by the
people accountable; draft the message plainly.

## Traps seen
- Validating a web server config as root creates root-owned log files and the next reload fails.
- Cleaning attacker data can break real users' history: check foreign keys first.
- Times: logs and DB in UTC, people in local time.
