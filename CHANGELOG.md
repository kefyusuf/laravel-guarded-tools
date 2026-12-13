# Changelog

All notable changes to `kefyusuf/laravel-guarded-tools` are documented here. The package follows [semantic versioning](https://semver.org); while the version is `0.x`, minor releases may change the API.

## 1.1.0 — (date set when tagging)

A minor release with the fixes made on `main` since 1.0.0. It adds one migration.

### Upgrading from 1.0.0

- Run `php artisan migrate`. It adds a nullable, unique `idempotency_key` column to `guarded_tool_evidence`. Only successful approved writes fill it, so existing rows and failed calls are unaffected.
- Packstub users: the test kit now enters the Packstub runtime the way packstub/agents 1.15 expects. Upgrade the package before moving a test suite to packstub/agents 1.15.

### Added

- Live write evals on laravel/ai (`agency:eval-writes`, 18/18) and Neuron AI (`tasks:eval-writes`, 15/15), including an approval whose arguments the person edits to point at another company. See `docs/write-eval-results.md`.

### Fixed

- Restore the parent budget and context after synchronous nested guarded runs.
- Roll back same-connection writes on a canonical error without reserving a successful replay key.
- Keep the explicit Packstub evaluation workspace until transcript and proposal extraction; the bundled synthetic lanes use Packstub v1.15.0.
- W4 write idempotency is now concurrency-safe: a successful approved write and its evidence commit atomically with a DB-unique idempotency key. An overlapping redelivery rolls back the losing business mutation and replays the stored winner result. Failed writes keep no key and remain retryable.

### Changed (pilots only, found by the live evals)

- laravel/ai pilot: the agent is conversational, so approved writes can resume; a `recent_time_entries` tool returns the ids the write tools take; the agent knows today's date.
- Neuron pilot: `open_tasks` returns task ids; the agent knows today's date and uses a provider that accepts tool-call replies without `content` (Hetzner leaves the key out).

## 1.0.0 — 2026-10-08

The first stable release. From here on, the public API changes incompatibly only in a new major version (semantic versioning). Classes marked `@internal` are not part of the public API. The packstub adapter is experimental: it follows packstub/agents' releases and can change in a minor version.

### Removed

- `GuardedTools\Ai\Guarded` (deprecated in 0.6). Use `GuardedTools\Guarded`.
- `GuardedTools\Testing\AssertsGuardedTools` (deprecated in 0.6). Use `AssertsGuardedPackstubTools`.

### Upgrading from 0.x

- Replace `use GuardedTools\Ai\Guarded;` with `use GuardedTools\Guarded;`.
- Replace `AssertsGuardedTools` with `AssertsGuardedPackstubTools` in packstub test classes.
- On plain laravel/ai, require `laravel/ai` in your own `composer.json` (since 0.5 the package does not install it).
- Run `php artisan migrate` (0.3 added `tool_call_id` to the evidence table).

## 0.6.0 — 2026-10-08

Preparing the 1.0 API. Old names keep working until 1.0.

### Deprecated

- `GuardedTools\Ai\Guarded` → `GuardedTools\Guarded`. The context is used by laravel/ai, Neuron AI and Prism tools, not only laravel/ai. The old name is an alias.
- `GuardedTools\Testing\AssertsGuardedTools` → `AssertsGuardedPackstubTools`. The old name read as if it covered every platform; it is the packstub kit. The old trait uses the new one.

### Added

- README quickstart for laravel/ai.

- Live write eval in the demo (`php artisan demo:eval-writes`): 5 scenarios × 3 runs with `Qwen3.8-27B`, 15/15 pass. See `docs/write-eval-results.md`.

### Changed

- Demo: `customer-lookup` returns the customer's `id`, so the model can pass it to the write tools (found by the live eval). The assistant's persona now says that changes wait for approval, and an answer rule stops it from saying a waiting change is being made.

## 0.5.0 — 2026-10-08

### Added

- **Prism adapter (read tools):** `GuardedTools\Prism\GuardedPrismTool` with the same read guarantees. Prism has no approval step and does not pass the tool call id, so there is no write base class.
- Test kit `AssertsGuardedPrismTools`, with a scripted provider that runs tools through Prism's own `CallsTools`, and `assertHandlerCannotBeReplaced()`.

### Changed

- **laravel/ai is no longer required.** It moved to `suggest`, next to Neuron AI and packstub/agents; install the platform you use. A Neuron app no longer gets laravel/ai (the Neuron pilot now runs without it). Upgrading on laravel/ai: keep `laravel/ai` in your own `composer.json` (packstub/agents installs it already).
- The test kit scripts calls with its own `GuardedTools\Testing\ScriptedCall`. Scripts with laravel/ai's `ToolCall` still work.

## 0.4.0 — 2026-10-08

### Added

- **Neuron AI adapter:** `GuardedTools\Neuron\GuardedNeuronTool` and `GuardedNeuronWriteTool` with the same read guarantees and W1–W7. Approval through Neuron's interrupt; the provider's tool call id as the idempotency key.
- Test kit `AssertsGuardedNeuronTools`, with `assertApprovalFlowEndToEnd()` (Neuron runs approved calls under its fake provider).
- `GuardedTools\Support\GuardsAccess`: `Guarded::visible()` and `hiddenCapabilities()` work for any platform's guarded tools.

### Changed

- The test kit counts only the queries made while a tool's own `query()` or `write()` runs (`GuardedCall::querying()`), so the pipeline's checks (for example re-reading the person from `users`) are not taken for the tool's queries. Tools that read `users` can now be checked.
- Tool names in the kit go through `guardedToolName()`.

## 0.3.0 — 2026-10-08

### Added

- **Write tools on plain laravel/ai:** `GuardedTools\Ai\GuardedWriteTool` for create, update and delete. Always approved by a person (W1); workspace-bound `findOwn()`, `insertOwn()`, `updateOwn()`, `deleteOwn()` and `notFound()` (W2); all checks again at execution (W3); one write per tool call id, person and workspace (W4); transaction rollback (W5); operation and before/after in the evidence (W6); `guarded-tools.max_writes_per_turn`, default 3 (W7).
- **Write tools on packstub/agents:** `GuardedTools\Packstub\GuardedAgentWriteTool` with the same W1–W7 (approval through packstub; idempotency key derived from the turn, the tool, the arguments and the call's position). A write tool marked `#[IsReadOnly]` is refused.
- Shared trait `GuardedTools\Support\WritesOwnRows`; shared kit trait `GuardedWriteAssertions` used by both `AssertsGuardedTools` and `AssertsGuardedAiTools`.
- Error code `NotFound`.
- Evidence column `tool_call_id` (new migration).
- Test kit: `assertWriteNeedsApproval`, `assertWriteIsWorkspaceBound`, `assertCannotWriteOtherWorkspaceRow`, `assertWriteRechecksAtExecution`, `assertWriteIsIdempotent`, `assertWriteBudgetIsEnforced`, `executeApprovedWrite()`.

### Changed

- packstub tools re-check the tool's ability with the person as stored now (defense in depth for an ability revoked during a turn).

## 0.2.0 — 2026-10-07

### Added

- **Plain laravel/ai support (no packstub):** `GuardedTools\Ai\GuardedTool` (Laravel Gate abilities), `GuardedTools\Ai\Guarded` (`run()`, `visible()`, `hiddenCapabilities()`, `membershipUsing()`), and the test kit `AssertsGuardedAiTools`.
- PHP 8.3 and Laravel 12 for the plain laravel/ai variant.

### Changed

- packstub/agents is now optional (`suggest`); versions below 1.7.1 are refused through `conflict`.
- Both base classes share one guard pipeline (`GuardedTools\Support\GuardedCall`); behavior on packstub is unchanged.
- The test kit is split into shared assertions and two adapters; `runGuardedTool()` returns a `ScriptedRun` and checks the call's name and arguments.

## 0.1.0 — 2026-10-07

First pre-release, for trial use.

### Added

- `GuardedTools\Packstub\GuardedAgentTool`: base class for read-only packstub/agents tools. On every call it counts the call against a per-turn budget, takes the workspace from packstub's context, re-reads the person and checks workspace membership, rejects unknown argument keys, validates arguments, runs the query in a savepoint, maps every exception to `UPSTREAM_UNAVAILABLE`, and writes one evidence row. The model gets only `status`, `data`, `error.code` and an opaque `evidenceId`.
- Canonical results (`GuardedTools\CanonicalToolResult`): `ok`, `empty`, `error`. Error codes: `BudgetExceeded`, `ContextMissing`, `PolicyDenied`, `InvalidToolArguments`, `UPSTREAM_UNAVAILABLE`.
- Canonical call-time refusals: when packstub refuses a call because the person lost the ability, the model gets `PolicyDenied` with evidence; packstub's `ToolAuthorized` event still fires.
- Evidence table `guarded_tool_evidence` with one row shape for every outcome.
- Per-turn tool-call budget: `guarded-tools.max_calls_per_turn` (default 8), reset on packstub's `TurnStarted`.
- `GuardedTools\Packstub\HiddenCapabilities`: names the tools the person may not use, so the agent can explain missing access without data.
- Test kit `GuardedTools\Testing\AssertsGuardedTools`: `assertToolIsWorkspaceBound`, `assertRejectsUnknownArguments`, `assertFailureIsCanonical`, `assertNonMemberIsDenied`, `assertRevokedMemberIsDenied`, `assertAbilityRefusalIsCanonical`, `assertToolCallBudgetIsEnforced`, `assertEvidenceChain`; helpers `failQueriesOn()`, `guardedToolTables()`, `guardedWorkspaceColumn()`.

### Requirements

PHP 8.4, Laravel 13, laravel/ai 1.x, packstub/agents **1.7.1 or newer** (1.7.0 is affected by [GHSA-3v46-4wxg-vjx7](https://github.com/packstub/agents/security/advisories/GHSA-3v46-4wxg-vjx7)).

### Tested on

SQLite, MySQL 8.4 and PostgreSQL 17, in a demo app and three apps with different tenancy models (70 tests, 17 mutation checks).

### Known gaps

- A call to a tool the person cannot see fails in laravel/ai before any tool code runs, so it gets no canonical result (it is safe: no query).
- Only read-only tools are covered.
- The base class depends on packstub's `AgentTool::run()` and `refused()` extension points; pin packstub's minor version.
