<?php

namespace BrunosCode\TwillSeoGeo\Tests;

use A17\Twill\TwillServiceProvider;
use BrunosCode\TwillSeoGeo\TwillSeoGeoServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            TwillServiceProvider::class,
            TwillSeoGeoServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // The admin routes run the session middleware, which needs a key.
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('translatable.locales', ['en', 'it']);
        $app['config']->set('twill.admin_app_url', '');
        $app['config']->set('twill.admin_app_path', 'admin');
        $app['config']->set('twill.admin_route_name_prefix', 'admin.');

        // testbench.yaml links the workbench SEO settings into the skeleton: keep the tests off them.
        $app['config']->set('seo-geo.features.head.settings_section', 'seogeotests.metadata');
    }
}
