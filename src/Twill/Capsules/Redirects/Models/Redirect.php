<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models;

use A17\Twill\Models\Contracts\TwillModelContract;
use BrunosCode\LaravelSeoGeo\Models\Redirect as BaseRedirect;
use BrunosCode\TwillSeoGeo\Twill\Concerns\IsTwillModule;
use Cartalyst\Tags\TaggableInterface;

/** A redirect, edited in SEO → Redirects. One in the trash is not answered. */
class Redirect extends BaseRedirect implements TaggableInterface, TwillModelContract
{
    use IsTwillModule;

    /** The browser field of the SEO fieldset that lists a record's redirects. */
    public const BROWSER_FIELD = 'seo_geo_redirects';

    /** The browser field of the redirect form that picks the record. */
    public const TARGET_FIELD = 'redirectable';
}
