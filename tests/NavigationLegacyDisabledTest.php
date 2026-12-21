<?php

namespace BrunosCode\TwillSeoGeo\Tests;

class NavigationLegacyDisabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('seo-geo.legacy-twill-navigation', false);
    }

    public function test_does_not_register_twill_navigation_when_legacy_flag_is_false(): void
    {
        $this->assertArrayNotHasKey('seo', config('twill-navigation') ?? []);
    }

    public function test_the_checklist_route_is_still_registered(): void
    {
        $this->assertStringEndsWith('/admin/seo/status', route('admin.seo.status.index'));
    }
}
