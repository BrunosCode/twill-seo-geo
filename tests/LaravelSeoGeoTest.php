<?php

use BrunosCode\LaravelSeoGeo\Images\RecordImages as BaseRecordImages;
use BrunosCode\LaravelSeoGeo\LaravelSeoGeoServiceProvider;
use BrunosCode\LaravelSeoGeo\Support\Models;
use BrunosCode\LaravelSeoGeo\Support\SiteLocales;
use BrunosCode\TwillSeoGeo\Images\RecordImages;
use BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models\NotFoundUrl;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Support\Facades\Route;

it('registers laravel-seo-geo once, and keeps it out of the discovery', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../composer.json'), true);
    $routes = collect(Route::getRoutes()->getRoutes())->map->uri();

    expect(app()->getProviders(LaravelSeoGeoServiceProvider::class))->toHaveCount(1)
        ->and($composer['extra']['laravel']['dont-discover'])->toBe(['brunoscode/laravel-seo-geo'])
        ->and($routes)->toContain('robots.txt', 'sitemap.xml', 'llms.txt');
});

it('gives it the locales and the admin of Twill, its models and its medias', function () {
    expect(SiteLocales::all())->toBe(['en', 'it'])
        ->and(config('seo-geo.features.redirects.except'))->toBe(['admin', 'admin/*'])
        ->and(config('seo-geo.features.not_found.ignore'))->toContain('wp-*', 'admin', 'admin/*')
        ->and(Models::redirect())->toBe(Redirect::class)
        ->and(Models::sitemapItem())->toBe(SitemapItem::class)
        ->and(Models::notFoundUrl())->toBe(NotFoundUrl::class)
        ->and(app(BaseRecordImages::class))->toBeInstanceOf(RecordImages::class);
});

it('does not answer a redirect in the trash', function () {
    migrateSeoGeo();
    $redirect = Redirect::create(['published' => true, 'source' => '/old', 'destination' => '/new']);

    $this->get('/old')->assertRedirect('/new');

    $redirect->delete();
    $this->get('/old')->assertNotFound();

    $redirect->restore();
    $this->get('/old')->assertRedirect('/new');
});

it('has the scopes Twill lists a module with', function () {
    migrateSeoGeo();
    Redirect::create(['published' => true, 'source' => '/on', 'destination' => '/x']);
    Redirect::create(['published' => false, 'source' => '/off', 'destination' => '/x']);
    Redirect::create(['published' => true, 'source' => '/gone', 'destination' => '/x'])->delete();
    NotFoundUrl::create(['path' => '/missing', 'hits' => 1]);

    expect(Redirect::query()->published()->pluck('source')->all())->toBe(['/on'])
        ->and(Redirect::query()->draft()->pluck('source')->all())->toBe(['/off'])
        ->and(Redirect::query()->onlyTrashed()->pluck('source')->all())->toBe(['/gone'])
        ->and(Redirect::query()->accessible()->count())->toBe(2)
        // Without the column nothing is filtered, as on any Twill model.
        ->and(NotFoundUrl::query()->published()->count())->toBe(1);
});
