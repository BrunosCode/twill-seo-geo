<?php

namespace BrunosCode\TwillSeoGeo\Tests;

class NavigationLegacyEnabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('seo-geo.legacy-twill-navigation', true);
    }

    public function test_registers_the_seo_entry_in_twill_navigation(): void
    {
        $nav = config('twill-navigation.seo');

        $this->assertSame('admin.seo.status.index', $nav['route']);
        $this->assertSame('admin.seo.status.index', $nav['primary_navigation']['status']['route']);
    }
}
