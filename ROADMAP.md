# Roadmap

The [v1 contract addendum](docs/current-contract-v1.md) and [changelog](CHANGELOG.md) distinguish the tagged release from development source. This page tracks next steps rather than changing the API or promising release dates.

| When | Work | Exit evidence |
| --- | --- | --- |
| Now | Document one provider-free tenant isolation exercise from the existing [demo app](demo-app/README-demo.md). [#56](https://github.com/kefyusuf/laravel-guarded-tools/issues/56) | A new developer follows the guide from a clean checkout and observes both the allowed and denied paths, with a recorded revision and expected output. |
| In parallel | Use the existing v1 reconciliation and safety backlog: [#43](https://github.com/kefyusuf/laravel-guarded-tools/issues/43), [#44](https://github.com/kefyusuf/laravel-guarded-tools/issues/44), [#45](https://github.com/kefyusuf/laravel-guarded-tools/issues/45), [#46](https://github.com/kefyusuf/laravel-guarded-tools/issues/46) and [#48](https://github.com/kefyusuf/laravel-guarded-tools/issues/48). | Keep supported behavior tied to executed evidence. This roadmap does not resolve those issues. |
| Before external pilots | Finish and explicitly close [M2 application acceptance](https://github.com/kefyusuf/laravel-guarded-tools/issues/3). | The first HTTP/auth/workspace slice passed. A provider-free demo is not a substitute for the gate. Keep external outreach paused until the complete M2 decision is recorded. |
| After the gate | Consider a small, opt-in Laravel community pilot. | Measure unaided quickstart completion and capture recurring setup or documentation issues. Treat a synthetic demo as a demo, not production adoption. |

Do not use real tenant data, provider credentials or production access for the public exercise.
