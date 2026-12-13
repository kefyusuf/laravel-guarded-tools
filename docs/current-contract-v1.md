# Current v1 contract addendum (revision 2)

This addendum is the reference for v1 API and guarantee scope. It supersedes the API, guarantee and milestone descriptions in [PRD v0.2](prd-v0.2.md); the original PRD remains unchanged as historical evidence. This reconciliation introduces no runtime changes. Its approval and revision are recorded by the review and merge of this document.

- **Released:** the immutable [v1.1.0 tag](https://github.com/kefyusuf/laravel-guarded-tools/releases/tag/v1.1.0). Revision 2 moves the rows that were unreleased in revision 1 to v1.1.0; the [v1.0.0 tag](https://github.com/kefyusuf/laravel-guarded-tools/releases/tag/v1.0.0) does not have them.
- **Development source:** [main compared with the tag](https://github.com/kefyusuf/laravel-guarded-tools/compare/v1.1.0...main). Unreleased evidence does not qualify the tagged artifact.
- **Internal acceptance:** [M2 #3](https://github.com/kefyusuf/laravel-guarded-tools/issues/3) is complete for the checked-in synthetic applications. The issue records the pinned HTTP, transaction, migration and consumer-install evidence. Internal acceptance does not establish external demand; M3 outreach remains paused.

## Read guarantees

G1–G7 apply to the documented read base classes for plain Laravel AI, Neuron AI, Prism and experimental Packstub, subject to the boundaries below. This does not qualify every framework/dependency combination: see [#44](https://github.com/kefyusuf/laravel-guarded-tools/issues/44).

| ID | Boundary | Implementation and verification anchor |
| --- | --- | --- |
| G1 | Workspace comes from host-established context; the app must use tenant-scoped queries. | [Guarded](../packages/guarded-tools/src/Guarded.php), adapter bases and `assertToolIsWorkspaceBound`. |
| G2 | Missing or non-member context is refused before domain queries. The app owns the membership decision. Mid-turn revocation claims are bounded by the adapter fixture for which they were tested. | [GuardedCall](../packages/guarded-tools/src/Support/GuardedCall.php), `assertNonMemberIsDenied`, `assertRevokedMemberIsDenied`. |
| G3 | Unknown keys or validation failures are refused before app-owned queries; auth and validation may query storage. | GuardedCall, `assertRejectsUnknownArguments`. |
| G4 | Distinguish successful, empty and failed results. Host-level refusals before execution can bypass this envelope. | [CanonicalToolResult](../packages/guarded-tools/src/CanonicalToolResult.php), demo output-shape and empty-result tests. |
| G5 | Exceptions do not expose their messages to the model. | GuardedCall, `assertFailureIsCanonical`. |
| G6 | Persist tool-level evidence when the store is available; suppress data if evidence fails. It does not verify statements in the final model answer. | GuardedCall, `assertEvidenceChain`, demo evidence-failure test. |
| G7 | Calls over the configured budget return `BudgetExceeded` without a domain query. Whole-run stop, deadline and cancellation are host-owned. Since v1.1.0, synchronous nested runs restore the parent budget; overlapping runs remain unsupported. See [ADR 0005](adr/0005-nested-turns-and-write-refusals.md). | [ToolCallBudget](../packages/guarded-tools/src/Budget/ToolCallBudget.php), `assertToolCallBudgetIsEnforced`. |
| G8 | When the adapter exposes the hidden-capability hint, it contains names and descriptions, not business data. No guarantee about how a free-text answer phrases a refusal. Do not assume blanket Prism parity for this hint. | Guarded::hiddenCapabilities and corresponding adapter demo fixtures. |

## Write guarantees

The write base classes target Laravel AI, Neuron AI and experimental Packstub. Prism is read-only. These guarantees assume the documented host approval path, the package-supported transactional connection and developer-authored scoped mutations. They cannot make external side effects or writes on other connections atomic.

| ID | Boundary | Implementation and verification anchor |
| --- | --- | --- |
| W1 | Host approval precedes execution on the supported host path. | Adapter write bases, `assertWriteNeedsApproval`; provider fakes test proposal and execution separately where needed. |
| W2 | Mutations are limited to the intended workspace when supported scoped helpers are used for each statement. | [WritesOwnRows](../packages/guarded-tools/src/Support/WritesOwnRows.php), `assertWriteIsWorkspaceBound`. |
| W3 | Recheck authorization/membership/arguments when the approved call executes. | GuardedCall, `assertWriteRechecksAtExecution`. |
| W4 | Replay of a successful call is DB-unique, also for overlapping redeliveries, since v1.1.0 and its upgrade migration; v1.0.0 qualifies sequential replay only. Distinct approved calls with equal arguments are distinct calls. | [Write tests](../demo-app/tests/Feature/GuardedWritesTest.php), [upgrade test](../demo-app/tests/Feature/EvidenceMigrationUpgradeTest.php). |
| W5 | A thrown callback exception rolls back supported-connection writes. Since v1.1.0, a returned canonical error rolls them back too; see [ADR 0005](adr/0005-nested-turns-and-write-refusals.md). | GuardedCall, demo thrown-write regression. |
| W6 | Audit rows record tool outcomes where evidence storage succeeds. Since v1.1.0, a successful write commits atomically with its evidence and rolls back when evidence storage fails; v1.0.0 records evidence after the callback transaction. | [Tagged transaction and evidence boundary](https://github.com/kefyusuf/laravel-guarded-tools/blob/v1.0.0/packages/guarded-tools/src/Support/GuardedCall.php#L91-L109), demo write/evidence regression. |
| W7 | Additional guarded-write budget for the current host turn. It does not stop the host run. | ToolCallBudget, `assertWriteBudgetIsEnforced`. |

The [package README](../packages/guarded-tools/README.md) documents the base classes, `Guarded`, `CanonicalToolResult`, test-kit assertions and evidence table. Internal classes are not public API. Follow the [security policy](../SECURITY.md) for integration responsibilities and reporting.
