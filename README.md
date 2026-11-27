# Claude Code skills for Laravel teams

A [Claude Code](https://docs.claude.com/en/docs/claude-code) plugin marketplace with skills learned
on production Laravel and payment platforms: faster CI, security patterns, payment patterns, and a
team process that keeps an AI assistant safe around merge requests and production.

## Install

```
/plugin marketplace add jiordiviera/laravel-team-skills
/plugin install team-workflow@laravel-team-skills
/plugin install laravel-ci@laravel-team-skills
```

## Plugins

| Plugin | Skills |
|---|---|
| `laravel-ci` | `laravel-ci-speedup`, `pest-sharding-and-coverage` (with a Clover merge script), `testing-prepare-database` |
| `laravel-security` | `outbound-http-ssrf` (with a reference guard), `webhook-authentication`, `app-key-rotation`, `incident-response-playbook` |
| `payments-patterns` | `payment-provider-adapter`, `prepaid-usage-wallet` |
| `team-workflow` | `strict-mr-review`, `ai-safe-prod-access`, `human-writing-style` |

Skills load on their own when a task matches their description. Code under `references/` and
`scripts/` is a starting point: read it and adapt it to your app.

## Contributing

Keep a skill short: the rule, why, how to apply. Follow `human-writing-style`. One folder per skill,
`SKILL.md` with a `name` equal to the folder and a `description` that says when to use it.

## License

MIT, see [LICENSE](LICENSE).
