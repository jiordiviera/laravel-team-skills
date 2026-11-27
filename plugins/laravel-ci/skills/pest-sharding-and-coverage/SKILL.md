---
name: pest-sharding-and-coverage
description: Split a Pest suite across parallel CI jobs (shards balanced by duration or by testsuites), keep each job under the runner's memory, and merge per-shard coverage into one figure and one diff report without phpcov running out of memory. Use when setting up or fixing test shards, uneven or OOM-killed CI jobs (exit 137), or a coverage:merge job.
---

# Pest sharding and coverage

## Two ways to shard
1. **Testsuites in `phpunit.xml`** (`Shard1`..`ShardN`, each a list of directories, the last one
   takes "everything else" with `<exclude>`), one CI job per suite with `--parallel` inside.
   Simple, works with `--parallel --processes`, but you rebalance by hand.
2. **`pest --shard=i/N`** with a committed `tests/.pest/shards.json` of measured durations
   (`pest --update-shards`). Balanced automatically, but `--shard` cannot be combined with
   `--parallel --processes`, and a test file missing from the JSON lands at random: regenerate the
   file from the JUnit reports of a full run whenever tests are added.

Rebalance on measured time, not file count: one slow class can be the floor of the whole job.
Keep a catch-all last shard so a new test directory is never silently skipped.

## Memory
Shared runners often cap a job at 1 to 2 GiB. A Pest process grows with each test it runs
and coverage drivers (pcov, Xdebug) grow much faster.
`exit 137` means the OOM killer, usually on a different test each run.

- Print the cgroup peak at the end of each job (`cat /sys/fs/cgroup/memory.peak`) to see the margin.
- More shards with fewer tests each beat more processes per job.
- Coverage: run it on the same shards as the normal suite (main branch or tags only if it is slow),
  each shard exporting `--coverage-clover=coverage/clover-shard-$SHARD.xml`.

## Merging coverage
`phpcov merge` loads every serialized `.cov` graph in memory at once and gets OOM-killed on big
suites. Clover XML is enough for line coverage: a line is covered if any shard executed it.
[scripts/merge-clover.php](scripts/merge-clover.php) does that in plain PHP (no Composer, no app
boot), prints `Lines: NN.NN% (covered/total)` and can write a Cobertura file for merge request diff
annotations, in seconds and with little memory.

## GitLab CI example
```yaml
test:
  parallel:
    matrix:
      - SHARD: ['1', '2', '3', '4', '5']
  script:
    - php -d pcov.enabled=1 -d pcov.directory=app vendor/bin/pest --testsuite Shard$SHARD --parallel --coverage-clover=coverage/clover-shard-$SHARD.xml
  artifacts:
    paths: [coverage/]

coverage:merge:
  needs: [{ job: test, artifacts: true }]
  script:
    - php scripts/merge-clover.php --cobertura=coverage.xml coverage/clover-shard-*.xml
  coverage: '/Lines:\s*\d+\.\d+%/'
  artifacts:
    reports:
      coverage_report: { coverage_format: cobertura, path: coverage.xml }
```

GitHub Actions: same idea with `strategy.matrix` and an `upload-artifact` / `download-artifact` pair.
