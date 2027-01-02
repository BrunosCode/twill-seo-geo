<?php

namespace BrunosCode\TwillSeoGeo\Tests;

use A17\Twill\Facades\TwillNavigation;
use A17\Twill\View\Components\Navigation\NavigationLink;
use Illuminate\Support\ServiceProvider;

/** An app that builds its navigation with TwillNavigation, in a provider that boots after the package. */
class NavigationBuilderTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        $appProvider = new class($app) extends ServiceProvider
        {
            public function boot(): void
            {
                TwillNavigation::addLink(NavigationLink::make()->title('Pages')->toExternalUrl('/pages'));
            }
        };

        return [...parent::getPackageProviders($app), $appProvider::class];
    }

    public function test_adds_the_seo_entry_after_the_links_of_the_app(): void
    {
        $this->assertSame([], config('twill-navigation', []));

        $read = fn (NavigationLink $link, string $property) => (fn () => $this->{$property})->call($link);
        [$pages, $seo] = TwillNavigation::buildNavigationTree()['left'];

        $this->assertSame(['Pages', 'SEO'], [$read($pages, 'title'), $read($seo, 'title')]);
        $this->assertSame(
            ['admin.seo.status.index', 'admin.seo.sitemapItems.index', 'admin.seo.redirects.index', 'admin.seo.notFoundUrls.index'],
            array_map(fn (NavigationLink $link) => $read($link, 'route'), $read($seo, 'children')),
        );
    }
}
