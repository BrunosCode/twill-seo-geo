<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

/** A remark on a page's SEO values, for its editors. */
final class Advice
{
    public const OK = 'ok';

    public const WARNING = 'warning';

    public const INFO = 'info';

    public function __construct(
        public readonly string $level,
        public readonly string $message,
    ) {}
}
