<?php

namespace GuardedTools\Support;

use GuardedTools\CanonicalToolResult;
use RuntimeException;

/** @internal Signals a rollback without discarding the callback's canonical result. */
final class CanonicalWriteRefusal extends RuntimeException
{
    public function __construct(public readonly CanonicalToolResult $result)
    {
        parent::__construct('A guarded write returned a canonical refusal.');
    }
}
