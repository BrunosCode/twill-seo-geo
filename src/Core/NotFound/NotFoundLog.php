<?php

namespace BrunosCode\TwillSeoGeo\Core\NotFound;

/** Where the paths answered with a 404 are counted. */
interface NotFoundLog
{
    /** @param  string  $path  Decoded, with a leading slash: "/old/page". */
    public function record(string $path, ?string $referer): void;
}
