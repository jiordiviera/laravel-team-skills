---
name: app-key-rotation
description: Rotate Laravel's APP_KEY without losing encrypted data - APP_PREVIOUS_KEYS, a re-encryption command with dry run and before/after fingerprints, then retiring the old key. Use when APP_KEY leaked (stolen .env, committed file) or on a scheduled rotation.
---

# APP_KEY rotation

`APP_KEY` encrypts cookies, sessions, signed URLs and every `encrypted` cast or `Crypt` value in the
database. Changing it alone makes all of that unreadable. Laravel 11+ can decrypt with older keys
listed in `APP_PREVIOUS_KEYS`, which makes a clean rotation possible.

## Steps
1. **Inventory** encrypted columns: `encrypted`, `encrypted:array`, `encrypted:json` casts,
   `Crypt::` calls, packages that encrypt (2FA secrets, OAuth client secrets, payment credentials).
2. Write a **re-encryption command** (one-off, tested locally):
   - `--dry-run`: count rows per column and unreadable values, change nothing;
   - `--table=` to run one table at a time;
   - `--fingerprint=file`: before the rotation, store a hash of each **decrypted** value;
   - `--compare=file`: after, decrypt with the new key and compare to the fingerprints;
   - chunked updates, no model events, resumable.
3. Generate the new key; set `APP_KEY=new`, `APP_PREVIOUS_KEYS=old` in your secret manager; deploy.
   The app keeps working (reads with either key, writes with the new one).
4. Run the fingerprint, then the re-encryption per table, off-peak for big tables.
5. `--compare`: identical except rows really changed by live traffic during the run, and values
   that were already unreadable before (report them, don't "fix" them).
6. Remove `APP_PREVIOUS_KEYS`, deploy. Delete every backup holding the old `.env` (`shred`).
7. Rotate everything else the leaked file contained: DB passwords, API keys, OAuth secrets
   ([incident-response-playbook](../incident-response-playbook/SKILL.md)).

## Side effects to announce
Existing sessions and remember-me cookies may be invalidated once the previous key is removed;
signed URLs issued before the rotation stop working.
