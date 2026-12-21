<?php

namespace BrunosCode\TwillSeoGeo\Core\Status;

final class Check
{
    public function __construct(
        public readonly string $label,
        public readonly bool $passed,
        public readonly ?string $detail = null,
    ) {}

    /**
     * A check that shows `$detail` only when it fails: the detail says what to fix.
     */
    public static function that(string $label, bool $passed, ?string $detail = null): self
    {
        return new self($label, $passed, $passed ? null : $detail);
    }
}
