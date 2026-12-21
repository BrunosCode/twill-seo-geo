<?php

namespace BrunosCode\TwillSeoGeo;

use A17\Twill\Facades\TwillCapsules;
use BrunosCode\TwillSeoGeo\Core\Canonical\CanonicalUrl;
use BrunosCode\TwillSeoGeo\Core\Head\ConfigSiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Head\SeoContext;
use BrunosCode\TwillSeoGeo\Core\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Robots\NoindexOutsideIndexableEnvironments;
use BrunosCode\TwillSeoGeo\Core\Robots\RobotsController;
use BrunosCode\TwillSeoGeo\Core\Robots\RobotsFeature;
use BrunosCode\TwillSeoGeo\Core\Sitemap\SitemapController;
use BrunosCode\TwillSeoGeo\Core\Sitemap\SitemapSource;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Http\Controllers\SeoStatusController;
use BrunosCode\TwillSeoGeo\Sitemap\Commands\SyncSitemapCommand;
use BrunosCode\TwillSeoGeo\Sitemap\DatabaseSitemapSource;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class TwillSeoGeoServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('twill-seo-geo')
            ->hasConfigFile('seo-geo')
            ->hasViews()
            ->hasCommand(SyncSitemapCommand::class)
            ->hasInstallCommand(function (InstallCommand $command) {
                $command->publishConfigFile();
            });
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(SiteDefaults::class, fn ($app) => $app->make(config('seo-geo.features.head.site_defaults', ConfigSiteDefaults::class)));
        $this->app->scoped(SeoContext::class);
        $this->app->bind(SitemapSource::class, fn ($app) => $app->make(config('seo-geo.features.sitemap.source', DatabaseSitemapSource::class)));
        $this->app->bind(CanonicalUrl::class, fn () => new CanonicalUrl(config('seo-geo.features.canonical', [])));
    }

    public function packageBooted(): void
    {
        // Twill's way, as in twill-translation-handler: the migrations run
        // with the app's, no publishing needed.
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        Blade::include('twill-seo-geo::fields.metadata', 'seoGeoFields');
        Blade::include('twill-seo-geo::fields.settings', 'seoGeoSettings');
        Blade::componentNamespace('BrunosCode\\TwillSeoGeo\\Core\\View\\Components', 'seo-geo');

        $this->registerPublicRoutes();
        $this->registerSitemap();
        $this->registerAdminRoutes();

        if (config('seo-geo.legacy-twill-navigation', true)) {
            $this->registerNavigation();
        }
    }

    protected function registerPublicRoutes(): void
    {
        if (! $this->app->make(FeatureRegistry::class)->isEnabled('robots')) {
            return;
        }

        $this->app->make(Router::class)
            ->get('robots.txt', RobotsController::class)
            ->name(RobotsFeature::ROUTE);

        // Global, so it also covers the responses outside the web group.
        if (config('seo-geo.features.robots.noindex_header', true)) {
            $this->app->make(Kernel::class)->pushMiddleware(NoindexOutsideIndexableEnvironments::class);
        }
    }

    protected function registerSitemap(): void
    {
        if (! $this->app->make(FeatureRegistry::class)->isEnabled('sitemap')) {
            return;
        }

        $router = $this->app->make(Router::class);
        $router->get('sitemap.xml', [SitemapController::class, 'index'])->name(SitemapController::INDEX_ROUTE);
        $router->get('sitemap-{locale}.xml', [SitemapController::class, 'locale'])
            ->where('locale', '[A-Za-z_-]+')
            ->name(SitemapController::LOCALE_ROUTE);

        // The listing of the URLs, a Twill module of the package.
        TwillCapsules::registerPackageCapsule(
            'SitemapItems',
            'BrunosCode\\TwillSeoGeo\\Twill\\Capsules\\SitemapItems',
            __DIR__.'/Twill/Capsules/SitemapItems',
            null,
            true,
            false,
        );
    }

    protected function registerAdminRoutes(): void
    {
        $groupConfig = [
            'middleware' => [
                config('twill.admin_middleware_group', 'web'),
                'twill_auth:twill_users',
            ],
            'prefix' => config('twill.admin_app_path', ''),
            'as' => config('twill.admin_route_name_prefix', 'admin.'),
        ];

        if ($domain = config('twill.admin_app_url')) {
            $groupConfig['domain'] = $domain;
        }

        $this->app->make(Router::class)->group($groupConfig, function (Router $router) {
            $router->get('seo/status', SeoStatusController::class)->name('seo.status.index');
        });
    }

    protected function registerNavigation(): void
    {
        $prefix = config('twill.admin_route_name_prefix', 'admin.');
        $config = Config::get('twill-navigation', []);

        $config['seo'] = [
            'title' => 'SEO',
            'route' => $prefix.'seo.status.index',
            'primary_navigation' => [
                'status' => [
                    'title' => 'Checklist',
                    'route' => $prefix.'seo.status.index',
                ],
            ],
        ];

        if ($this->app->make(FeatureRegistry::class)->isEnabled('sitemap')) {
            $config['seo']['primary_navigation']['sitemapItems'] = [
                'title' => 'Sitemap',
                'route' => $prefix.'seo.sitemapItems.index',
            ];
        }

        Config::set('twill-navigation', $config);
    }
}
