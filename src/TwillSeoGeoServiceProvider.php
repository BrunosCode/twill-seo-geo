<?php

namespace BrunosCode\TwillSeoGeo;

use A17\Twill\Facades\TwillAppSettings;
use A17\Twill\Facades\TwillCapsules;
use A17\Twill\Facades\TwillNavigation;
use A17\Twill\Services\Settings\SettingsGroup;
use A17\Twill\View\Components\Navigation\NavigationLink;
use BrunosCode\LaravelSeoGeo\Images\RecordImages as BaseRecordImages;
use BrunosCode\LaravelSeoGeo\LaravelSeoGeoServiceProvider;
use BrunosCode\LaravelSeoGeo\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Http\Controllers\SeoStatusController;
use BrunosCode\TwillSeoGeo\Images\RecordImages;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * The Twill side of laravel-seo-geo, which answers the public URLs: its
 * provider is registered here and not discovered, so it always starts from
 * this package's config.
 */
class TwillSeoGeoServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('twill-seo-geo')
            ->hasConfigFile('seo-geo')
            ->hasViews()
            ->hasInstallCommand(function (InstallCommand $command) {
                // Not publish(): it would look for the tag with the package name before it.
                $command->publishConfigFile()->endWith(
                    fn (InstallCommand $command) => $command->callSilently('vendor:publish', ['--tag' => 'seo-geo-settings']),
                );
            });
    }

    public function packageRegistered(): void
    {
        // The image sitemap and the alt text advice read the Twill medias.
        $this->app->bind(BaseRecordImages::class, RecordImages::class);

        // Before any provider boots, once the config of Twill is there.
        $this->app->isBooted() ? $this->setTwillDefaults() : $this->app->booting(fn () => $this->setTwillDefaults());

        $this->app->register(LaravelSeoGeoServiceProvider::class);
    }

    /** What depends on the config of Twill: the locales of the site, where the admin is, the medias of the settings. */
    protected function setTwillDefaults(): void
    {
        if (blank(config('seo-geo.locales'))) {
            config(['seo-geo.locales' => array_values(array_filter((array) config('translatable.locales'), 'is_string'))]);
        }

        $admin = trim((string) config('twill.admin_app_path', 'admin'), '/');
        $paths = $admin !== '' ? [$admin, $admin.'/*'] : [];

        if (config('seo-geo.features.redirects.except') === null) {
            config(['seo-geo.features.redirects.except' => $paths]);
        }

        config(['seo-geo.features.not_found.ignore' => array_values(array_unique([...(array) config('seo-geo.features.not_found.ignore', []), ...$paths]))]);

        // Twill drops the medias of a role without crops when the settings are saved.
        config(['twill.settings.crops' => (array) config('twill.settings.crops') + [
            'default_social_image' => ['default' => config('seo-geo.features.meta.og_image_crops.default') ?? [['name' => 'default', 'ratio' => 0]]],
            'organization_logo' => ['default' => [['name' => 'free', 'ratio' => 0, 'minValues' => ['width' => 112, 'height' => 112]]]],
        ]]);
    }

    public function packageBooted(): void
    {
        // Twill's way, as in twill-translation-handler: the migrations run
        // with the app's, no publishing needed.
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        Blade::include('twill-seo-geo::fields.metadata', 'seoGeoFields');
        Blade::include('twill-seo-geo::fields.settings', 'seoGeoSettings');

        // The view of the SEO settings section: Twill reads it from the app.
        $this->publishes([
            __DIR__.'/../resources/stubs/settings-metadata.blade.php' => resource_path('views/twill/settings/seo/metadata.blade.php'),
        ], 'seo-geo-settings');

        $this->registerCapsules();
        $this->registerSettingsGroup();
        $this->registerAdminRoutes();

        if (config('seo-geo.legacy-twill-navigation', true)) {
            // Once every provider has added the links of the app.
            $this->app->booted(fn () => $this->registerNavigation());
        }
    }

    /** The listings of the SEO section, Twill modules of the package. */
    protected function registerCapsules(): void
    {
        foreach (['sitemap' => 'SitemapItems', 'redirects' => 'Redirects', 'not_found' => 'NotFoundUrls'] as $feature => $capsule) {
            if ($this->app->make(FeatureRegistry::class)->isEnabled($feature)) {
                TwillCapsules::registerPackageCapsule(
                    $capsule,
                    'BrunosCode\\TwillSeoGeo\\Twill\\Capsules\\'.$capsule,
                    __DIR__.'/Twill/Capsules/'.$capsule,
                    null,
                    true,
                    false,
                );
            }
        }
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

    /**
     * The SEO entry, where the app keeps its own: in the twill-navigation
     * config or in the TwillNavigation builder. Twill refuses the two
     * together, so an empty config means the builder.
     */
    protected function registerNavigation(): void
    {
        $entry = $this->navigationEntry();

        if (Config::get('twill-navigation', []) !== []) {
            Config::set('twill-navigation.seo', $entry);

            return;
        }

        $link = fn (array $item) => NavigationLink::make()
            ->title($item['title'])
            ->forRoute($item['route'], $item['params'] ?? [])
            ->doNotAddSelfAsFirstChild();

        TwillNavigation::addLink($link($entry)->setChildren(array_values(array_map($link, $entry['primary_navigation']))));
    }

    /** @return array{title: string, route: string, primary_navigation: array<string, array{title: string, route: string, params?: array<string, string>}>} */
    protected function navigationEntry(): array
    {
        $prefix = config('twill.admin_route_name_prefix', 'admin.');
        $links = ['status' => ['title' => 'Checklist', 'route' => $prefix.'seo.status.index']];

        foreach (['sitemap' => ['sitemapItems', 'Sitemap'], 'redirects' => ['redirects', 'Redirects'], 'not_found' => ['notFoundUrls', '404']] as $feature => [$module, $title]) {
            if ($this->app->make(FeatureRegistry::class)->isEnabled($feature)) {
                $links[$module] = ['title' => $title, 'route' => $prefix."seo.{$module}.index"];
            }
        }

        if (($group = $this->settingsGroup()) !== null) {
            $links['settings'] = ['title' => 'Settings', 'route' => $prefix.'app.settings.page', 'params' => ['group' => $group]];
        }

        return ['title' => 'SEO', 'route' => $prefix.'seo.status.index', 'primary_navigation' => $links];
    }
}
