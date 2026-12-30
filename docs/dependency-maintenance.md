# Dependency maintenance boundary

The root and package manifests describe the installable library. The seven
maintained applications (the order-desk demo and six synthetic pilots) have
their own Composer locks. These are exact application test fixtures, not lock
constraints imposed on consumers.

On 2026-12-30, a fresh `composer audit --locked` reported 33 advisories across
11 packages in each of the seven maintained locks. The patched resolution
retains existing framework/adapter versions and existing major dependency
lines (including Symfony 7.4 for HTTP, routing and mail). It updates the
affected libraries and necessary transitive dependencies. The seven maintained
locks returned zero reported advisories after the update; this is a dated
advisory-database result, not a guarantee of absence of vulnerabilities or
of production deployment safety.

The CI job **Maintained demo and pilot Composer lock audit** audits all seven
locks, including development dependencies, on each existing test workflow
trigger. It fails if any audit fails; no advisory IDs are ignored and no
security policy is disabled.

## Frozen experimental evidence

`spike-m0` and `spike-packstub` are original, deliberately pinned experiments.
Their historical reports concern their exact original versions. The audit
on 2026-12-30 reported 46 and 48 advisories respectively. Composer refused
a security update because both manifests pin `laravel/ai 1.0.1`;
the Packstub spike is also pinned to `packstub/agents 1.7.1`.
They are **not maintained installation targets, not in the application CI
matrix, and must not be installed or executed**. Their lockfiles are retained
unchanged to preserve evidence. Do not bypass Composer advisory blocking.
Use the maintained demo instead.

The remaining historical risk must not be represented as an audit pass for
the repository as a whole. A future decision can preserve the snapshots at an
immutable historical revision and remove them from the active tree, or
requalify the experiments with patched dependencies and new evidence.
