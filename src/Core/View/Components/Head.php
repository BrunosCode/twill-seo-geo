<?php

namespace BrunosCode\TwillSeoGeo\Core\View\Components;

use BrunosCode\TwillSeoGeo\Core\Head\SeoContext;
use BrunosCode\TwillSeoGeo\Core\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Head\Verification;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** <x-seo-geo::head />: the SEO tags of the page, in the layout's <head>. */
class Head extends Component
{
    public function __construct(
        protected SeoContext $seo,
        protected SiteDefaults $site,
    ) {}

    public function render(): View
    {
        return view('twill-seo-geo::head', [
            'seo' => $this->seo->resolve(),
            'siteName' => $this->site->siteName(),
            'twitterSite' => $this->site->twitterSite(),
            'structuredData' => $this->seo->structuredData(),
            'verifications' => Verification::tags($this->site->verifications()),
        ]);
    }
}
