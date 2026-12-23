<?php

namespace Workbench\App\Providers;

use A17\Twill\Facades\TwillRoutes;
use Illuminate\Support\Env;
use Illuminate\Support\ServiceProvider;
use Workbench\App\Http\Controllers\PageController;
use Workbench\App\Models\Homepage;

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
        config()->set('seo-geo.models', [Homepage::class, ...array_values(PageController::MODULES)]);
        // The package registers the SEO settings group: testbench.yaml links its view.
        config()->set('twill.enabled.settings', true);
    }

    public function boot(): void
    {
        // The Organization and the site search of the structured data; in
        // boot, once the package has merged its config.
        config()->set('seo-geo.features.structured_data.organization.name', 'Demo');
        config()->set('seo-geo.features.structured_data.organization.logo', '/logo.png');
        config()->set('seo-geo.features.structured_data.search_url', '/search?q={search_term_string}');
        config()->set('seo-geo.features.llms.summary', 'The demo site of the Twill SEO and GEO package.');

        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'workbench');

        config()->set('twill-navigation.homepage', ['title' => 'Home', 'singleton' => true]);

        foreach (['pages' => 'Pages', 'posts' => 'Posts', 'products' => 'Products', 'events' => 'Events', 'faqs' => 'FAQs'] as $module => $title) {
            config()->set("twill-navigation.{$module}", ['title' => $title, 'module' => true]);
        }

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
