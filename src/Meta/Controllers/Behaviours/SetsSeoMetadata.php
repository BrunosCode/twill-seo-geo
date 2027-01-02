<?php

namespace BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours;

use BrunosCode\LaravelSeoGeo\Head\ProvidesSeoData;
use BrunosCode\LaravelSeoGeo\Head\SeoContext;

/**
 * For front-end controllers: the same call as twill-metadata's SetsMetadata,
 * so moving from it needs only the trait swapped.
 */
trait SetsSeoMetadata
{
    public function setMetadata(ProvidesSeoData $describable): void
    {
        app(SeoContext::class)->for($describable);
    }
}
