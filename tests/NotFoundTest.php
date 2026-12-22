<?php

use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models\NotFoundUrl;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Repositories\RedirectRepository;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    migrateSeoGeo();
    Route::get('/exists', fn () => 'ok');
});

it('counts the 404s of a path, with the last referer', function () {
    $this->get('/old/page');
    $this->get('/old/page/', ['referer' => 'https://elsewhere.test/link']);

    $url = NotFoundUrl::query()->sole();
    expect($url->path)->toBe('/old/page')
        ->and($url->hits)->toBe(2)
        ->and($url->last_referer)->toBe('https://elsewhere.test/link')
        ->and($url->last_seen_at)->not->toBeNull();
});

it('leaves out other methods, other statuses, the noise and the admin', function () {
    $this->post('/posted');
    $this->get('/exists');
    $this->get('/wp-login.php');
    $this->get('/admin/missing');

    expect(NotFoundUrl::query()->count())->toBe(0);
});

it('stops adding paths past max_rows, but still counts the ones there', function () {
    config(['seo-geo.features.not_found.max_rows' => 1]);

    $this->get('/first');
    $this->get('/second');
    $this->get('/first');

    expect(NotFoundUrl::query()->pluck('hits', 'path')->all())->toBe(['/first' => 2]);
});

it('drops the paths a published redirect now answers', function () {
    foreach (['/old', '/en/promo', '/it/promo', '/kept'] as $path) {
        NotFoundUrl::create(['path' => $path, 'hits' => 3]);
    }

    Redirect::create(['published' => false, 'source' => '/kept', 'destination' => '/x']);
    Redirect::create(['published' => true, 'source' => 'old/', 'destination' => '/x']);
    Redirect::create(['published' => true, 'source' => 'promo', 'destination' => '/x', 'auto_prepend_locale' => true]);

    expect(NotFoundUrl::query()->pluck('path')->all())->toBe(['/kept']);
});

it('opens a new redirect with the source of the 404', function () {
    $this->app['request']->query->set('source', '/old/page');

    expect(app(RedirectRepository::class)->newInstance()->source)->toBe('/old/page');
});

it('flags the paths with many hits', function () {
    NotFoundUrl::create(['path' => '/popular', 'hits' => 50]);
    NotFoundUrl::create(['path' => '/rare', 'hits' => 1]);

    $check = collect(app(FeatureRegistry::class)->get('not_found')->checks())->keyBy('label')['No 404 with many hits'];

    expect($check->passed)->toBeFalse()
        ->and($check->detail)->toContain('/popular (50)')
        ->and($check->detail)->not->toContain('/rare');
});
