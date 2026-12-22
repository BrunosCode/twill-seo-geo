<?php

namespace BrunosCode\TwillSeoGeo\Core\Redirects;

final class RedirectTarget
{
    public function __construct(
        public readonly string $url,
        public readonly int $status,
    ) {}
}
