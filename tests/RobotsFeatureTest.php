<?php

use BrunosCode\TwillSeoGeo\Core\Robots\RobotsFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

function robotsChecks(): array
{
    $feature = app(FeatureRegistry::class)->get('robots');

    return collect($feature->checks())->mapWithKeys(fn (Check $check) => [$check->label => $check])->all();
}

beforeEach(function () {
    $this->robotsFile = sys_get_temp_dir().'/seo_geo_robots_'.uniqid().'.txt';
    File::put($this->robotsFile, "User-agent: *\nAllow: /\n");
    config(['seo-geo.features.robots.file' => $this->robotsFile]);
});

afterEach(function () {
    File::delete([$this->robotsFile, public_path('robots.txt')]);
});

it('passes every check on a correct setup', function () {
    expect(collect(robotsChecks())->every->passed)->toBeTrue();
});

it('is the robots feature of the default config', function () {
    expect(app(FeatureRegistry::class)->get('robots'))->toBeInstanceOf(RobotsFeature::class);
});

it('fails when another route answers /robots.txt', function () {
    Route::get('robots.txt', fn () => 'app robots');

    expect(robotsChecks()['/robots.txt is served by the package']->passed)->toBeFalse();
});

it('fails when a static public/robots.txt shadows the route', function () {
    File::ensureDirectoryExists(public_path());
    File::put(public_path('robots.txt'), 'static');

    $check = robotsChecks()['No static public/robots.txt'];

    expect($check->passed)->toBeFalse()
        ->and($check->detail)->toContain('delete the file');
});

it('fails and names the path when the robots file is missing', function () {
    File::delete($this->robotsFile);

    $check = robotsChecks()['robots.txt for indexable environments exists'];

    expect($check->passed)->toBeFalse()
        ->and($check->detail)->toContain($this->robotsFile);
});
