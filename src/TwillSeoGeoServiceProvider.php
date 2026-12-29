<?php

namespace BrunosCode\TwillSeoGeo;

use A17\Twill\Facades\TwillAppSettings;
use A17\Twill\Facades\TwillCapsules;
use A17\Twill\Services\Settings\SettingsGroup;
use BrunosCode\TwillSeoGeo\Core\Canonical\CanonicalUrl;
use BrunosCode\TwillSeoGeo\Core\Head\ConfigSiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Head\SeoContext;
use BrunosCode\TwillSeoGeo\Core\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Hreflang\Hreflang;
use BrunosCode\TwillSeoGeo\Core\IndexNow\IndexNow;
use BrunosCode\TwillSeoGeo\Core\IndexNow\PendingUrls;
use BrunosCode\TwillSeoGeo\Core\Llms\LlmsController;
use BrunosCode\TwillSeoGeo\Core\Llms\LlmsSource;
use BrunosCode\TwillSeoGeo\Core\Llms\ServeMarkdownPages;
use BrunosCode\TwillSeoGeo\Core\NotFound\NotFoundLog;
use BrunosCode\TwillSeoGeo\Core\NotFound\RecordNotFound;
use BrunosCode\TwillSeoGeo\Core\Redirects\Commands\NginxRedirectsCommand;
use BrunosCode\TwillSeoGeo\Core\Redirects\HandleRedirects;
use BrunosCode\TwillSeoGeo\Core\Redirects\LinkedUrls;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectResolver;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectSource;
use BrunosCode\TwillSeoGeo\Core\Robots\NoindexOutsideIndexableEnvironments;
use BrunosCode\TwillSeoGeo\Core\Robots\RobotsController;
use BrunosCode\TwillSeoGeo\Core\Robots\RobotsFeature;
use BrunosCode\TwillSeoGeo\Core\Sitemap\SitemapController;
use BrunosCode\TwillSeoGeo\Core\Sitemap\SitemapSource;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Core\StructuredData\StructuredDataGraph;
use BrunosCode\TwillSeoGeo\Http\Controllers\SeoStatusController;
use BrunosCode\TwillSeoGeo\IndexNow\Commands\IndexNowCommand;
use BrunosCode\TwillSeoGeo\IndexNow\IndexNowFeature;
use BrunosCode\TwillSeoGeo\Llms\DatabaseLlmsSource;
use BrunosCode\TwillSeoGeo\Llms\LlmsFeature;
use BrunosCode\TwillSeoGeo\NotFound\DatabaseNotFoundLog;
use BrunosCode\TwillSeoGeo\Redirects\DatabaseRedirectSource;
use BrunosCode\TwillSeoGeo\Redirects\Listeners\RedirectChangedUrl;
use BrunosCode\TwillSeoGeo\Sitemap\Commands\SyncSitemapCommand;
use BrunosCode\TwillSeoGeo\Sitemap\DatabaseSitemapSource;
use BrunosCode\TwillSeoGeo\Sitemap\Events\SitemapUrlChanged;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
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
            ->hasCommand(NginxRedirectsCommand::class)
            ->hasCommand(IndexNowCommand::class)
            ->hasInstallCommand(function (InstallCommand $command) {
                // Not publish(): it would look for the tag with the package name before it.
                $command->publishConfigFile()->endWith(
                    fn (InstallCommand $command) => $command->callSilently('vendor:publish', ['--tag' => 'seo-geo-settings']),
                );
            });
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(SiteDefaults::class, fn ($app) => $app->make(config('seo-geo.features.head.site_defaults', ConfigSiteDefaults::class)));
        $this->app->scoped(SeoContext::class);
        $this->app->bind(SitemapSource::class, fn ($app) => $app->make(config('seo-geo.features.sitemap.source', DatabaseSitemapSource::class)));
        $this->app->bind(Hreflang::class, fn () => new Hreflang(config('seo-geo.features.hreflang', [])));
        $this->app->bind(StructuredDataGraph::class, fn ($app) => new StructuredDataGraph($app->make(SiteDefaults::class), $app->make(Hreflang::class), config('seo-geo.features.structured_data', [])));
        $this->app->bind(CanonicalUrl::class, fn () => new CanonicalUrl(config('seo-geo.features.canonical', [])));
        $this->app->bind(RedirectSource::class, fn ($app) => $app->make(config('seo-geo.features.redirects.source', DatabaseRedirectSource::class)));
        $this->app->bind(LlmsSource::class, fn ($app) => $app->make(config('seo-geo.features.llms.source', DatabaseLlmsSource::class)));
        $this->app->bind(IndexNow::class, fn () => new IndexNow((array) config('seo-geo.features.indexnow', [])));
        $this->app->scoped(PendingUrls::class);
        $this->app->bind(NotFoundLog::class, fn ($app) => $app->make(config('seo-geo.features.not_found.log', DatabaseNotFoundLog::class)));
        $this->app->bind(RedirectResolver::class, fn ($app) => new RedirectResolver($app->make(RedirectSource::class), new LinkedUrls, $this->redirectLocales()));
    }

    public function packageBooted(): void
    {
        // Twill's way, as in twill-translation-handler: the migrations run
        // with the app's, no publishing needed.
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        Blade::include('twill-seo-geo::fields.metadata', 'seoGeoFields');
        Blade::include('twill-seo-geo::fields.settings', 'seoGeoSettings');
        Blade::componentNamespace('BrunosCode\\TwillSeoGeo\\Core\\View\\Components', 'seo-geo');

        // The view of the SEO settings section: Twill reads it from the app.
        $this->publishes([
            __DIR__.'/../resources/stubs/settings-metadata.blade.php' => resource_path('views/twill/settings/seo/metadata.blade.php'),
        ], 'seo-geo-settings');

        $this->registerPublicRoutes();
        $this->registerSitemap();
        $this->registerRedirects();
        $this->registerLlms();
        $this->registerIndexNow();
        $this->registerNotFound();
        $this->registerSettingsGroup();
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

    protected function registerRedirects(): void
    {
        if (! $this->app->make(FeatureRegistry::class)->isEnabled('redirects')) {
            return;
        }

        if (config('seo-geo.features.redirects.except') === null) {
            $admin = trim((string) config('twill.admin_app_path', 'admin'), '/');
            config(['seo-geo.features.redirects.except' => $admin !== '' ? [$admin, $admin.'/*'] : []]);
        }

        // Global and before the routing: also URLs no route answers any more.
        if (config('seo-geo.features.redirects.middleware', true)) {
            $this->app->make(Kernel::class)->pushMiddleware(HandleRedirects::class);
        }

        Event::listen(SitemapUrlChanged::class, RedirectChangedUrl::class);

        TwillCapsules::registerPackageCapsule(
            'Redirects',
            'BrunosCode\\TwillSeoGeo\\Twill\\Capsules\\Redirects',
            __DIR__.'/Twill/Capsules/Redirects',
            null,
            true,
            false,
        );
    }

    protected function registerLlms(): void
    {
        if (! $this->app->make(FeatureRegistry::class)->isEnabled('llms')) {
            return;
        }

        $this->app->make(Router::class)->get('llms.txt', LlmsController::class)->name(LlmsFeature::ROUTE);

        // Global and before the routing: the app's routes don't know the .md URLs.
        if (config('seo-geo.features.llms.markdown_pages', true)) {
            $this->app->make(Kernel::class)->pushMiddleware(ServeMarkdownPages::class);
        }
    }

    protected function registerIndexNow(): void
    {
        if (! $this->app->make(FeatureRegistry::class)->isEnabled('indexnow')) {
            return;
        }

        $key = $this->app->make(IndexNow::class)->key();

        // The key file proves the site is ours.
        if (IndexNow::isValidKey($key)) {
            $this->app->make(Router::class)
                ->get("{$key}.txt", fn () => response($key, 200, ['Content-Type' => 'text/plain; charset=UTF-8']))
                ->name(IndexNowFeature::KEY_ROUTE);
        }

        // One submission per request or command, once it is answered.
        $this->app->terminating(fn () => $this->app->make(PendingUrls::class)->flush());
    }

    protected function registerNotFound(): void
    {
        if (! $this->app->make(FeatureRegistry::class)->isEnabled('not_found')) {
            return;
        }

        $admin = trim((string) config('twill.admin_app_path', 'admin'), '/');

        if ($admin !== '') {
            config(['seo-geo.features.not_found.ignore' => [...(array) config('seo-geo.features.not_found.ignore', []), $admin, $admin.'/*']]);
        }

        // Global: the 404s of URLs no route answers are the ones that matter.
        $this->app->make(Kernel::class)->pushMiddleware(RecordNotFound::class);

        TwillCapsules::registerPackageCapsule(
            'NotFoundUrls',
            'BrunosCode\\TwillSeoGeo\\Twill\\Capsules\\NotFoundUrls',
            __DIR__.'/Twill/Capsules/NotFoundUrls',
            null,
            true,
            false,
        );
    }

    /** @return list<string> */
    protected function redirectLocales(): array
    {
        $locales = config('seo-geo.features.redirects.locales') ?? config('translatable.locales') ?? [config('app.locale')];

        return array_values(array_filter(array_map(fn ($locale) => is_string($locale) ? $locale : null, (array) $locales)));
    }

    /**
     * The settings group of the site defaults (seo.metadata), under SEO in
     * the navigation instead of Settings. Only once the app has its views:
     * Twill reads the sections from resources/views/twill/settings/{group}.
     */
    protected function registerSettingsGroup(): void
    {
        if ($this->settingsGroup() === null) {
            return;
        }

        TwillAppSettings::registerSettingsGroup(
            SettingsGroup::make()->name($this->settingsGroup())->label('SEO')->doNotAutoRegisterMenu()
        );
    }

    /** The settings group named by seo-geo.features.head.settings_section, when the app can show it. */
    protected function settingsGroup(): ?string
    {
        $group = Str::before(config('seo-geo.features.head.settings_section', 'seo.metadata'), '.');

        return TwillAppSettings::settingsAreEnabled() && is_dir(resource_path("views/twill/settings/{$group}"))
            ? $group
            : null;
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

        if ($this->app->make(FeatureRegistry::class)->isEnabled('redirects')) {
            $config['seo']['primary_navigation']['redirects'] = [
                'title' => 'Redirects',
                'route' => $prefix.'seo.redirects.index',
            ];
        }

        if ($this->app->make(FeatureRegistry::class)->isEnabled('not_found')) {
            $config['seo']['primary_navigation']['notFoundUrls'] = [
                'title' => '404',
                'route' => $prefix.'seo.notFoundUrls.index',
            ];
        }

        if (($group = $this->settingsGroup()) !== null) {
            $config['seo']['primary_navigation']['settings'] = [
                'title' => 'Settings',
                'route' => $prefix.'app.settings.page',
                'params' => ['group' => $group],
            ];
        }

        Config::set('twill-navigation', $config);
    }
}
