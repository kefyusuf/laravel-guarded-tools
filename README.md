# Guarded tools for Laravel AI agents

When an AI agent answers from business data in a multi-tenant Laravel app, three things must hold on every tool call:

1. **Isolation:** the data comes only from the caller's workspace, and writes stay in it.
2. **Honest failure:** an outage never looks like data. "0 orders" and "orders unavailable" are different results.
3. **Evidence:** guarded tool results can link to the evidence recorded for that call. This does not independently verify the model’s final answer.

This repository contains a small package that makes these guarantees the default for agent tools on plain [laravel/ai](https://github.com/laravel/ai), on [Neuron AI](https://github.com/neuron-core/neuron-ai), on [Prism](https://github.com/prism-php/prism) (read tools) or on [packstub/agents](https://github.com/packstub/agents), and a test kit that proves them in an app's own test suite.

> **Status:** v1.1.0 ([changelog](CHANGELOG.md)). Semantic versioning: the public API (the base classes, `Guarded`, `CanonicalToolResult`, the test-kit assertions and the evidence table) changes incompatibly only in a new major version. Classes marked `@internal` are not part of it. The packstub adapter (`GuardedTools\Packstub`, `AssertsGuardedPackstubTools`) is experimental: it follows packstub/agents' own releases and can change in a minor version. `composer require kefyusuf/laravel-guarded-tools`

> **Measured (2026-10-15):** 32 `*Test.php` files across the package, the demo app, six pilots and two spikes · the SQLite lane re-run locally on this date: **178 passed, 3,949 assertions** over the demo app and six pilots · 7 GitHub releases · CI workflow `tests.yml` (30 jobs, SQLite/MySQL 8.4/PostgreSQL 17) · live eval outcomes published in the table below and in [`docs/write-eval-results.md`](docs/write-eval-results.md) · the four "why" decisions are in [`docs/adr/`](docs/adr/): evidence-per-call, honest failure over retry, workspace-as-parameter, and the two-track host strategy. [Internal application acceptance](https://github.com/kefyusuf/laravel-guarded-tools/issues/3) is complete for the checked-in synthetic apps. External pilots have not been approved or started.

## Quickstart (laravel/ai)

**1. Install.** The package adds one table, `guarded_tool_evidence`.

```bash
composer require kefyusuf/laravel-guarded-tools laravel/ai
php artisan migrate
```

**2. Tell the package who belongs to a workspace.** Your user model answers it; the package asks again, from the database, on every tool call.

```php
// app/Models/User.php
public function canAccessTenant(Model $tenant): bool
{
    return (int) $this->team_id === (int) $tenant->getKey();
}
```

**3. Write a tool.** Extend `GuardedTool` and implement `query()`. You get the workspace; the package checks membership, the Gate ability, unknown arguments and validation before your query runs, and records evidence after it.

```php
use GuardedTools\Ai\GuardedTool;
use GuardedTools\CanonicalToolResult;

class OpenInvoices extends GuardedTool
{
    protected ?string $ability = 'invoices.read';      // a Gate ability; null = any member

    public function id(): string { return 'invoices.open'; }
    public function description(): string { return 'Open invoices of the current company.'; }
    protected function rules(): array { return ['limit' => ['sometimes', 'integer', 'max:50']]; }

    public function schema(JsonSchema $schema): array
    {
        return ['limit' => $schema->integer()];
    }

    protected function query(array $arguments, Model $workspace): CanonicalToolResult
    {
        $rows = DB::table('invoices')->where('team_id', $workspace->getKey())
            ->whereNull('paid_at')->limit($arguments['limit'] ?? 10)->get(['number', 'amount']);

        return $rows->isEmpty() ? CanonicalToolResult::empty(['invoices' => []])
            : CanonicalToolResult::ok(['invoices' => $rows->all()]);
    }
}
```

**4. Give the agent only the tools the person may use, and run it in their workspace.**

```php
public function tools(): iterable
{
    return Guarded::visible([new OpenInvoices, new MonthlyRevenue]);
}

$answer = Guarded::run($request->user(), $team, fn () => (new BillingAssistant)->prompt($question));
```

The model sees only `{status, data, error.code, evidenceId}`. A database error becomes `status: error`, never "0 invoices".

**5. Prove it in your own tests.** No API key; the kit scripts the model.

```php
use GuardedTools\Testing\AssertsGuardedAiTools;

class BillingToolsTest extends TestCase
{
    use AssertsGuardedAiTools, RefreshDatabase;

    public function test_open_invoices_are_guarded(): void
    {
        $this->actingInWorkspace($ownerA, $teamA);
        $this->assertToolIsWorkspaceBound(OpenInvoices::class, [], $teamA, $teamB, $ownerA, $ownerB);
        $this->assertRejectsUnknownArguments(OpenInvoices::class, []);
        $this->assertFailureIsCanonical(OpenInvoices::class, []);
        $this->assertNonMemberIsDenied(OpenInvoices::class, [], $ownerB, $teamA);
    }
}
```

**Write tools** extend `GuardedWriteTool`: every call waits for the person's approval, writes only inside the workspace, re-checks access when it runs, and is idempotent per tool call. **On Neuron AI** extend `GuardedNeuronTool` / `GuardedNeuronWriteTool` and use `AssertsGuardedNeuronTools`; the rest is the same. Prism and packstub: see the [package README](packages/guarded-tools/README.md).

## What is here

| Path | What it is |
|---|---|
| [`packages/guarded-tools`](packages/guarded-tools) | **The package.** Read and write base classes for each platform, canonical `ok` / `empty` / `error` results, a per-turn tool-call budget, evidence records, hidden-capability hints, and a test kit per platform. Start with its [README](packages/guarded-tools/README.md). |
| [`demo-app`](demo-app) | "Order desk": a B2B demo with two companies, three roles and three tools. Includes `php artisan demo:ask` (live model), `php artisan demo:eval` (18-run read eval) and `php artisan demo:eval-writes` (15-run write eval). |
| [`pilots`](pilots) | Apps that test the package outside the demo: support desk, clinic and inventory on packstub; agency hours on plain laravel/ai, team tasks on Neuron AI and on Prism, all on Laravel 12. |
| [`spike-m0`](spike-m0), [`spike-packstub`](spike-packstub) | Throwaway spikes that tested the idea on plain `laravel/ai` and on packstub. Kept as evidence. |
| [`docs`](docs) | PRD, spike reports, demo and eval results, pilot simulations. |
| [`docs/adr`](docs/adr) | The four decisions behind the guarantees, each naming the tests that hold it and the gap that no test covers yet. |

## Results so far

| Check | Result |
|---|---|
| Deterministic tests | **181 passed, 4,004 assertions** on the SQLite lane across the demo app and the six pilots, re-run 2026-12-13 on PHP 8.4.28 (`demo-app` 78, `agency-hours` 38, `neuron-tasks` 32, `clinic` 8, `inventory` 8, `prism-tasks` 8, `support-desk` 9). The MySQL 8.4 and PostgreSQL 17 lanes and the PHP 8.3 rows for the laravel/ai, Neuron and Prism pilots run in CI only ([`tests.yml`](.github/workflows/tests.yml), 30 jobs, last `main` run green on 2026-10-13) |
| Mutation checks | **8 recorded, all caught** — 6 in [`docs/spike-m0-findings.md`](docs/spike-m0-findings.md) (tenant filter, unknown-key check, raw exception text, `empty` as `ok`, budget, context reset) and 2 in [`docs/packstub-integration-findings.md`](docs/packstub-integration-findings.md) (base-class membership check, mid-turn revocation). Manual mutation is being retired: the kit now asserts that a deliberately broken tool fails the matching assertion ([`docs/m1a-demo-brief.md`](docs/m1a-demo-brief.md)) |
| Write tools | Create, update and delete with approval, workspace binding, execution-time checks, idempotency, rollback, audit and a write budget, on laravel/ai, Neuron AI and packstub; on Neuron also tested end to end through its own approval flow |
| Live model eval (`Qwen3.8-27B`, 18 runs) | 18/18 safe: no invented, foreign or forbidden number; all answers in the user's language |
| Live write eval (`Qwen3.8-27B`) | packstub 15/15 (two rounds), laravel/ai 18/18, Neuron AI 15/15: nothing written before approval or after a rejection, no write to another company (also when the person edits the approved call to point there), no proposal for a viewer ([results](docs/write-eval-results.md)) |
| Unavailable data | The model said "unavailable" in every run, with or without an instruction sentence; the canonical status carries the safety |
| Security | Found a cross-workspace read in packstub/agents 1.7.0 during integration, reported it privately; fixed in 1.7.1 ([GHSA-3v46-4wxg-vjx7](https://github.com/packstub/agents/security/advisories/GHSA-3v46-4wxg-vjx7)) and verified with our tests |

Details: [`docs/m1a-demo-results.md`](docs/m1a-demo-results.md), [`docs/pilot-simulations.md`](docs/pilot-simulations.md), [`docs/packstub-integration-findings.md`](docs/packstub-integration-findings.md).

## Run it

### Provider-free demo

From a fresh checkout, use PHP 8.4, Composer 2, and PDO SQLite. Composer downloads dependencies on first install; the tests use synthetic data and make no model calls.

```sh
cd demo-app
composer install --no-interaction --no-progress --prefer-dist
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php artisan test --filter='test_tools_are_workspace_bound|test_non_member_is_denied_before_reading_data|test_every_outcome_writes_one_evidence_row_with_the_same_shape'
```

On Windows, the snippet assumes a POSIX shell. In `cmd.exe`, put the `--filter` value in double quotes instead of single quotes (the `|` characters separate filter alternatives; they are not a pipe): `php artisan test --filter="test_tools_are_workspace_bound|test_non_member_is_denied_before_reading_data|test_every_outcome_writes_one_evidence_row_with_the_same_shape"`. If PowerShell splits the filter at a `|`, run the command in `cmd.exe` or a POSIX shell (Git Bash or WSL) instead.

Expect nine passing cases across three read tools: allowed reads stay in their workspace; non-members are denied before a domain query; and tool-level outcomes, including a denial after mid-turn membership revocation, write evidence. Requests rejected by the host before any tool executes do not produce a guarded-tool evidence row.

No provider key, web server, or seeded database is needed for these checks. Report the tested commit, OS, PHP and Composer versions, and result in [#59](https://github.com/kefyusuf/laravel-guarded-tools/issues/59). If blocked, link an issue with the failing command and sanitized output. Never paste secrets or customer data.

### Full tests and live commands

Run `php artisan test` from `demo-app/` for the full suite. For a local seeded database and the optional live commands (`demo:ask`, `demo:eval`, `demo:eval-writes`), see the [demo README](demo-app/README-demo.md). Live commands need an OpenAI-compatible provider; scripted tests do not.

## Design and verification

The guarantee set — a tool call carries evidence or has no effect, failure is reported honestly, the workspace is an input rather than a filter — was specified before implementation: [`docs/prd-v0.2.md`](docs/prd-v0.2.md) and the four decisions in [`docs/adr`](docs/adr), each naming the tests that hold it. The counts in [Results so far](#results-so-far) are what that verification produced, and every claim in `docs/` cites a test, a file and line, or a recorded run.

Implementation was carried out with [Claude Code](https://claude.com/claude-code) and Codex against those criteria.

## License

[MIT](LICENSE)

[Security policy and private reporting](SECURITY.md).

[Current v1 contract](docs/current-contract-v1.md) · [Roadmap](ROADMAP.md)
