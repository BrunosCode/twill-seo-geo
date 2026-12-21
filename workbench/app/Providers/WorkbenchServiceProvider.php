<?php

namespace Workbench\App\Providers;

use A17\Twill\Facades\TwillAppSettings;
use A17\Twill\Facades\TwillRoutes;
use A17\Twill\Services\Settings\SettingsGroup;
use Illuminate\Support\Env;
use Illuminate\Support\ServiceProvider;
use Workbench\App\Models\Page;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Env::getRepository()->set('ADMIN_APP_URL', '');
        Env::getRepository()->set('ADMIN_APP_PATH', 'admin');

        config()->set('twill.admin_app_url', '');
        config()->set('twill.admin_app_path', 'admin');
        config()->set('translatable.locales', ['en', 'it']);

        // The demo module lives in the workbench, not in App\.
        config()->set('twill.namespace', 'Workbench\App');
        config()->set('seo-geo.models', [Page::class]);
        config()->set('twill.enabled.settings', true);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'workbench');

        // The settings section of twill-metadata: testbench.yaml links its view.
        TwillAppSettings::registerSettingsGroup(SettingsGroup::make()->name('seo')->label('SEO'));

        config()->set('twill-navigation.pages', ['title' => 'Pages', 'module' => true]);

        // Twill loads routes/twill.php from the app's base path: the workbench
        // registers its own.
        TwillRoutes::registerRoutes(
            $this->app['router'],
            TwillRoutes::getRouteGroupOptions(),
            TwillRoutes::getRouteMiddleware(),
            TwillRoutes::supportSubdomainRouting(),
            'Workbench\App\Http\Controllers\Twill',
            __DIR__.'/../../routes/twill.php',
            true,
        );
    }
}
