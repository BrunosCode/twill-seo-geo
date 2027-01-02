<?php

namespace BrunosCode\TwillSeoGeo\Tests;

use A17\Twill\Facades\TwillAppSettings;
use BrunosCode\TwillSeoGeo\TwillSeoGeoServiceProvider;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

class SettingsGroupTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('twill.enabled.settings', true);
        $app['config']->set('seo-geo.legacy-twill-navigation', true);
        $app['config']->set('twill-navigation', ['pages' => ['title' => 'Pages', 'module' => true]]);
        $app['config']->set('seo-geo.features.head.settings_section', 'seogeogroup.metadata');

        // Twill shows a group only once its views exist: the package checks it before booting.
        File::ensureDirectoryExists($app->resourcePath('views/twill/settings/seogeogroup'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(resource_path('views/twill/settings/seogeogroup'));

        parent::tearDown();
    }

    public function test_registers_the_settings_group_under_seo(): void
    {
        $group = TwillAppSettings::getGroupForName('seogeogroup');

        $this->assertSame('SEO', $group->getLabel());
        $this->assertSame(
            ['title' => 'Settings', 'route' => 'admin.app.settings.page', 'params' => ['group' => 'seogeogroup']],
            config('twill-navigation.seo.primary_navigation.settings'),
        );
    }

    public function test_publishes_the_settings_view(): void
    {
        // Read the mapping only: the testbench app links the workbench view at that path.
        $paths = ServiceProvider::pathsToPublish(TwillSeoGeoServiceProvider::class, 'seo-geo-settings');

        $this->assertSame([resource_path('views/twill/settings/seo/metadata.blade.php')], array_values($paths));
        $this->assertStringContainsString('@seoGeoSettings', File::get(array_key_first($paths)));
    }
}
