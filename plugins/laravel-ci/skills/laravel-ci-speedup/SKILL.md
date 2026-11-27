---
name: laravel-ci-speedup
description: Make a slow Laravel + Pest test suite fast in CI and locally - measure first, then trim the per-test boot, cache config, seed once per worker, load a schema dump, and remove sleeps and stray HTTP. Use when tests or CI jobs are slow, when a pipeline takes too long to give feedback, or before adding more CI parallelism.
---

# Laravel CI speedup

Laravel rebuilds the application for every test. On a suite of a few thousand tests, the boot and
the database setup usually cost more than the tests themselves. Fix those first, then parallelize.

## 1. Measure
- Time the suite per class (`--log-junit report.xml`, then sort test cases by time).
- Time one boot: a test that only asserts `true`, run 200 times.
- Count queries of the slowest factories (`DB::enableQueryLog()` around `Model::factory()->create()`).
Write the numbers down: every change below should move one of them.

## 2. Trim the boot (biggest win per test)
Most API tests never touch the admin panel, the dev tools or the queue dashboard. Skip their
service providers when a test does not need them, and keep a full boot for the tests that do
(by folder, by an explicit class list, or by an env variable). See
[references/light-boot.php](references/light-boot.php).

- Filter both the package manifest providers and `config('app.providers')`.
- A route file may call macros those providers register (`Route::livewire(...)`): register a stub.
- Skipping the admin panel and dev tools often removes most of the boot time of an API test.

## 3. Cache the config per process
Loading every `config/*.php` file on each boot is pure waste when the environment does not change
inside a worker. Memoize the raw config array keyed by a hash of `$_ENV`, `$_SERVER` and `getenv()`
(see [references/cached-test-config.php](references/cached-test-config.php)). Keep
`configurationIsCached()` false so packages still merge their config. Cached routes help too.

## 4. Seed once per worker, then use transactions
`RefreshDatabase` plus seeders on every test re-runs the seeders thousands of times. Migrate and seed
**once per worker process**, then wrap each test in a transaction that is rolled back. See
[testing-prepare-database](../testing-prepare-database/SKILL.md) and
[references/refreshes-and-seeds-database.php](references/refreshes-and-seeds-database.php).

## 5. Faster schema
With hundreds of migrations, load a schema dump (`php artisan schema:dump`) instead of migrating.
It turns minutes of migrations into seconds.

## 6. Cheaper data
- Factories that create a company/tenant often trigger observers that create dozens of rows.
  Bulk-insert in observers, memoize lookups, and turn off cosmetic work in tests (default icons,
  thumbnails) with a config flag.
- Reuse heavy fixtures through `SAVEPOINT`s instead of recreating them per test.
- Request-scoped caches for values read many times per request (tenant settings, custom fields).

## 7. Remove waiting
- `sleep()`, retry back-offs and real timeouts: fake the clock or set the delays to 0 in tests.
- `Http::preventStrayRequests()` in the base test case; route SDKs that bypass Laravel's client to a
  dead proxy so a stray call fails fast instead of timing out.
- Narrow auto-discovery that scans the whole app in tests (event sourcing, listeners).

## 8. Only then: parallelism
`--parallel` per job, then shards across jobs ([pest-sharding-and-coverage](../pest-sharding-and-coverage/SKILL.md)).

Done in this order, these steps usually cut CI time by half or more before any new runner is added.
