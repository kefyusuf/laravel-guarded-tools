# Roadmap

The [v1 contract addendum](docs/current-contract-v1.md) and [changelog](CHANGELOG.md) distinguish the tagged release from development source. This page tracks next steps rather than changing the API or promising release dates.

| When | Work | Exit evidence |
| --- | --- | --- |
| Now | Release v1.1.0 from `main`. It carries the nested-run, write-rollback, concurrent-idempotency and Packstub 1.15 test-kit fixes that v1.0.0 does not have. | A `v1.1.0` tag, the published-consumer workflow pinned to that tag, and the contract addendum no longer marking those rows as unreleased. |
| Now | Document the provider-free demo in the README ([#67](https://github.com/kefyusuf/laravel-guarded-tools/pull/67)) and have a first-time Laravel developer complete it ([#59](https://github.com/kefyusuf/laravel-guarded-tools/issues/59)). | A trial recorded in #59 with the tested revision, operating system, PHP and Composer versions, and any blocker fixed and retested. |
| Done | Provider-free first run ([#56](https://github.com/kefyusuf/laravel-guarded-tools/issues/56)), the v1 reconciliation and safety backlog ([#43](https://github.com/kefyusuf/laravel-guarded-tools/issues/43)–[#46](https://github.com/kefyusuf/laravel-guarded-tools/issues/46), [#48](https://github.com/kefyusuf/laravel-guarded-tools/issues/48)) and [M2 application acceptance](https://github.com/kefyusuf/laravel-guarded-tools/issues/3) for the synthetic apps. | See each closed issue. |
| Separate decision | Consider a small, opt-in Laravel community pilot only after approval. | Measure unaided quickstart completion and capture recurring setup or documentation issues. Treat a synthetic demo as a demo, not production adoption. |

Do not use real tenant data, provider credentials or production access for the public exercise.
