<?php

namespace BrunosCode\TwillSeoGeo\Tests;

class NavigationLegacyEnabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('seo-geo.legacy-twill-navigation', true);
        $app['config']->set('twill-navigation', ['pages' => ['title' => 'Pages', 'module' => true]]);
    }

    public function test_registers_the_seo_entry_in_twill_navigation(): void
    {
        $nav = config('twill-navigation.seo');

        $this->assertSame(['pages', 'seo'], array_keys(config('twill-navigation')));

        $this->assertSame('admin.seo.status.index', $nav['route']);
        $this->assertSame('admin.seo.status.index', $nav['primary_navigation']['status']['route']);
    }
}
