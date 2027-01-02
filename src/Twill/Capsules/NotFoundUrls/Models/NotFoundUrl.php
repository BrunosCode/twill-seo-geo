<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models;

use A17\Twill\Models\Contracts\TwillModelContract;
use BrunosCode\LaravelSeoGeo\Models\NotFoundUrl as BaseNotFoundUrl;
use BrunosCode\TwillSeoGeo\Twill\Concerns\IsTwillModule;
use Cartalyst\Tags\TaggableInterface;

/** A path answered with a 404, listed in SEO → 404. */
class NotFoundUrl extends BaseNotFoundUrl implements TaggableInterface, TwillModelContract
{
    use IsTwillModule;
}
