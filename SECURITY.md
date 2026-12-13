# Security policy

## Version coverage

The current stable release is v1.0.0. Please reproduce against the latest stable tag when practical, and include the exact tag or commit and adapter in your report. The development branch may contain unreleased fixes or different runtime guarantees; older releases are not independently qualified by current CI. No response-time or backport SLA is promised.

## Report privately

On the [GitHub Security page](https://github.com/kefyusuf/laravel-guarded-tools/security), choose **Report a vulnerability**. Do not use a public issue for security reports. Include the affected version, adapter, boundary, and expected and observed behavior using minimal synthetic data. Omit API keys, credentials, tenant records and private evidence. Please coordinate disclosure through the private report while the maintainers assess it.

## Integration boundaries

The host application authenticates the actor, resolves workspace membership from trusted server context, defines authorization and supplies workspace-scoped queries and writes. Use the documented guarded APIs and the host adapter’s approval/resume path for writes. A guarded tool is not a sandbox for arbitrary application callbacks. Do not rely on nested or overlapping guarded runs as isolation boundaries; see [the lifecycle contract issue](https://github.com/kefyusuf/laravel-guarded-tools/issues/45).

The application owns evidence access controls, retention and redaction. Minimize arguments and before/after data; do not forward evidence to the model or external log sinks by default. Keep the original write evidence available for your supported redelivery window. Evidence can describe what a tool returned; it does not independently verify the final answer written by a model.
