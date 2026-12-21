<?php

use BrunosCode\TwillSeoGeo\Core\Robots\RobotsController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->robotsFile = sys_get_temp_dir().'/seo_geo_robots_'.uniqid().'.txt';
    File::put($this->robotsFile, "User-agent: *\nAllow: /\n");
    config(['seo-geo.features.robots.file' => $this->robotsFile]);
});

afterEach(function () {
    File::delete($this->robotsFile);
});

it('disallows everything outside the indexable environments', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent(RobotsController::DISALLOW_ALL);
});

it('serves the project file in an indexable environment', function () {
    $this->app['env'] = 'production';

    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent("User-agent: *\nAllow: /\n");
});

it('reads the indexable environments from config', function () {
    config(['seo-geo.features.robots.indexable_environments' => ['staging']]);
    $this->app['env'] = 'staging';

    $this->get('/robots.txt')->assertContent("User-agent: *\nAllow: /\n");
});

it('answers 404 in an indexable environment without its file', function () {
    $this->app['env'] = 'production';
    File::delete($this->robotsFile);

    $this->get('/robots.txt')->assertNotFound();
});

it('sends X-Robots-Tag: noindex outside the indexable environments', function () {
    $this->get('/robots.txt')->assertHeader('X-Robots-Tag', 'noindex');
    $this->get('/missing-page')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex');
});

it('sends no X-Robots-Tag in an indexable environment', function () {
    $this->app['env'] = 'production';

    $this->get('/robots.txt')->assertHeaderMissing('X-Robots-Tag');
});

it('keeps the X-Robots-Tag directives the app sets', function () {
    Route::get('/with-header', fn () => response('ok')->header('X-Robots-Tag', 'nofollow'));

    expect($this->get('/with-header')->headers->all('x-robots-tag'))->toBe(['nofollow', 'noindex']);

    Route::get('/with-noindex', fn () => response('ok')->header('X-Robots-Tag', 'noindex, nofollow'));

    expect($this->get('/with-noindex')->headers->all('x-robots-tag'))->toBe(['noindex, nofollow']);
});
