<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

/** A model, or any object, that knows the SEO values of its page. */
interface ProvidesSeoData
{
    public function seoData(): SeoData;
}
