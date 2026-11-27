---
name: testing-prepare-database
description: Prepare a seeded template database for parallel Laravel tests with an artisan command that runs outside PHPUnit, and isolate it from real services (S3, mail, broadcasting, search, external APIs) so it cannot fail or leak in CI. Use when a "prepare test database" step fails in CI, when seeders call external services, or when setting up per-worker test databases.
---

# Preparing the test database

## The pattern
For MySQL/PostgreSQL suites, build the database once, then clone it for each parallel worker:

1. A command such as `php artisan testing:prepare-database` migrates (or loads the schema dump) and
   seeds a **template** database. It refuses any database whose name does not contain `test`.
2. Each worker gets its own copy (`{db}_test_{token}`), cloned from the template (dump/restore or
   `CREATE DATABASE … TEMPLATE` on PostgreSQL), much faster than seeding again.
3. Tests run in transactions on their copy.

With SQLite `:memory:`, skip the template and seed once per worker
([laravel-ci-speedup](../laravel-ci-speedup/SKILL.md)).

## The trap: this command runs outside PHPUnit
Everything your base `TestCase` fakes (`Storage::fake`, `Http::preventStrayRequests`, `Mail::fake`)
is **not** active in an artisan command. `phpunit.xml` env overrides are not applied either: the
command reads the CI `.env`. Observers fired by seeders then hit real services. Real case: a
company observer attached default icons to an S3 disk; the CI keys had been rotated, so every shard
failed in `prepare` with `Disk named 's3' cannot be accessed`.

Isolate the command itself:

```php
public function handle(): int
{
    abort_unless(str_contains(config('database.connections.mysql.database'), 'test'), 1, 'Refusing a non-test database.');

    $this->isolateEnvironment();
    $fakeDisks = $this->fakeDisks(['s3', 's3_public', 's3_private']);

    try {
        $this->call('migrate:fresh', ['--force' => true]);
        $this->call('db:seed', ['--force' => true]);
    } finally {
        foreach ($fakeDisks as $root) {
            File::deleteDirectory($root);
        }
    }

    return self::SUCCESS;
}

private function isolateEnvironment(): void
{
    config([
        'broadcasting.default' => 'null',
        'scout.driver' => 'null',
        'mail.default' => 'array',
        'queue.default' => 'sync',
        // turn off every integration a seeder or observer can reach (CRM sync, LLM keys, webhooks...)
    ]);
}
```

## Checklist
- [ ] The command refuses non-test databases.
- [ ] Disks, mail, broadcasting, search and HTTP integrations are faked or nulled inside it.
- [ ] A test covers the command (it runs the seeders with invalid cloud credentials and passes).
- [ ] CI runs it before the shards and fails fast with a readable message.
