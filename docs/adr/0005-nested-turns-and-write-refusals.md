# ADR 0005: Synchronous nested turns and canonical write refusals

## Decision

On development source, a synchronous nested `Guarded::run()` opens a fresh child turn. On normal return or an exception, the parent actor, workspace, turn ID, read/write counters and per-fingerprint occurrences are restored. Nested calls do not silently reset or share the parent budget. This lifecycle is for synchronous nesting only; overlapping async executions are not a supported isolation model.

Write callbacks on the supported transactional connection return `ok` after a successful mutation, or `empty` for a successful no-op (the callback must not mutate when it returns `empty`). Both remain successful replay outcomes when there is an approved call key. A returned canonical `error` rolls back the write transaction or savepoint before the original refusal is recorded without a success key. A subsequent approved retry may succeed once. A thrown exception still produces a fail-closed upstream error. A successful mutation and its evidence are atomic on the same connection; cross-connection writes and external side effects are outside the guarantee.

## Evidence

The original test-only head failed both a nested budget restoration assertion and a write-after-refusal rollback assertion. Tests observe actor/workspace and all budget counters, failed audit and replay keys, same-connection effects, and normal/exception unwinding. The database/adapter matrix, not a mock or the existence of this ADR, qualifies the change.

This is unreleased source behavior; it does not change v1.0.0 or complete M2.
