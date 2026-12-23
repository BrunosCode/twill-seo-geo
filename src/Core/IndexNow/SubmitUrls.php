<?php

namespace BrunosCode\TwillSeoGeo\Core\IndexNow;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Submits URLs to IndexNow, off the request that changed them. */
class SubmitUrls implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** @param  list<string>  $urls */
    public function __construct(public readonly array $urls) {}

    public function handle(IndexNow $indexNow): void
    {
        if ($indexNow->submits()) {
            $indexNow->submit($this->urls);
        }
    }
}
