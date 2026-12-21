<?php

namespace BrunosCode\TwillSeoGeo\Tests;

use BrunosCode\TwillSeoGeo\Core\Robots\RobotsFeature;
use Illuminate\Support\Facades\Route;

class RobotsDisabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('seo-geo.features.robots.enabled', false);
    }

    public function test_does_not_register_the_robots_route_when_disabled(): void
    {
        $this->assertFalse(Route::has(RobotsFeature::ROUTE));
        $this->get('/robots.txt')->assertNotFound();
    }

    public function test_sends_no_x_robots_tag_when_disabled(): void
    {
        $this->get('/robots.txt')->assertHeaderMissing('X-Robots-Tag');
    }
}
